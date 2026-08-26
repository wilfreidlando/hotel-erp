<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Billing;

use App\Domain\Billing\Actions\ConsolidateFolioIntoInvoiceAction;
use App\Domain\Billing\Exceptions\CreditLimitExceededException;
use App\Domain\Billing\Models\CityLedgerAccount;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Folio\Enums\FolioChargeSource;
use App\Domain\Folio\Models\Folio;
use App\Domain\Folio\Models\FolioCharge;
use App\Domain\Guest\Models\Guest;
use App\Domain\Identity\Models\User;
use App\Domain\Partner\Enums\PartnerType;
use App\Domain\Partner\Models\Partner;
use App\Domain\Reservation\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * ADR-0063 — deux défauts corrigés dans la même Action :
 *   1. Seul le folio le plus récemment clos d'une réservation était
 *      consolidé en facture — les charges des autres folios (un
 *      folio CITY, par exemple) n'étaient jamais facturées,
 *      silencieusement.
 *   2. `city_ledger_account_id` était codé en dur à `null` sur la
 *      facture, quel que soit le folio d'origine — le rattachement
 *      compte débiteur posé par l'écran `FolioTypeSelector` se
 *      perdait toujours au moment de facturer.
 */
final class ConsolidateFolioIntoInvoiceActionTest extends TestCase
{
    use RefreshDatabase;

    private const string ACTOR_ID = '0197b1c2-4444-7000-8000-000000000004';

    private Establishment $establishment;
    private Reservation $reservation;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $group = Group::factory()->create();
        $this->establishment = Establishment::factory()->create(['group_id' => $group->id]);
        // `guest_id` is never null through the real creation path
        // (`CreateReservationAction` always resolves or creates a
        // minimal Guest, M9-É22) — the factory default is an
        // artificial test-fixture gap, not a reachable production
        // state; `ConsolidateFolioIntoInvoiceAction` needs a real
        // customer to build an invoice, same as any other reservation.
        $guest = Guest::factory()->create(['establishment_id' => $this->establishment->id]);
        $this->reservation = Reservation::factory()->create([
            'establishment_id' => $this->establishment->id,
            'guest_id' => $guest->id,
        ]);
        $this->user = User::factory()->create();
    }

    private function makeAccount(string $creditLimit = '1000000.00'): CityLedgerAccount
    {
        $partner = Partner::create([
            'establishment_id' => $this->establishment->id,
            'type' => PartnerType::CORPORATE,
            'name' => 'Entreprise Test',
            'is_active' => true,
        ]);

        return CityLedgerAccount::create([
            'establishment_id' => $this->establishment->id,
            'partner_id' => $partner->id,
            'credit_limit' => $creditLimit,
            'balance' => '0.00',
            'payment_terms_days' => 45,
            'is_active' => true,
        ]);
    }

    private function makeClosedFolioWithCharge(int $unitPriceCents, ?string $cityLedgerAccountId = null, ?string $folioType = null): Folio
    {
        $folio = Folio::factory()->create([
            'establishment_id' => $this->establishment->id,
            'reservation_id' => $this->reservation->id,
            // Unique (establishment_id, reservation_id, folio_type) —
            // two closed folios on the same reservation must differ.
            'folio_type' => $folioType ?? ($cityLedgerAccountId !== null ? 'city' : 'guest'),
            'status' => 'CLOSED',
            'closed_at' => now(),
            'opened_by_user_id' => $this->user->id,
            'city_ledger_account_id' => $cityLedgerAccountId,
        ]);

        FolioCharge::create([
            'establishment_id' => $this->establishment->id,
            'folio_id' => $folio->id,
            'description' => 'Nuitée',
            'quantity' => 1,
            'unit_price_cents' => $unitPriceCents,
            'total_cents' => $unitPriceCents,
            'currency' => 'XAF',
            'occurred_at' => now(),
            'posted_by_user_id' => $this->user->id,
            'source' => FolioChargeSource::ROOM_CHARGE,
            'lamport_seq' => 1,
        ]);

        return $folio;
    }

    #[Test]
    public function consolidates_every_closed_folio_not_only_the_most_recent(): void
    {
        // Chronological order matters: the GUEST folio closes AFTER
        // the CITY one — the bug only consolidated the LAST closed
        // folio, so this ordering would have dropped the CITY folio.
        $cityFolio = $this->makeClosedFolioWithCharge(30000, null, 'city');
        $cityFolio->update(['closed_at' => now()->subMinute()]);
        $guestFolio = $this->makeClosedFolioWithCharge(10000, null, 'guest');
        $guestFolio->update(['closed_at' => now()]);

        $invoices = app(ConsolidateFolioIntoInvoiceAction::class)->execute($this->reservation->fresh(), self::ACTOR_ID);

        $this->assertCount(2, $invoices);
        $folioIds = array_map(fn (Invoice $i) => $i->folio_id, $invoices);
        $this->assertContains($cityFolio->id, $folioIds);
        $this->assertContains($guestFolio->id, $folioIds);
    }

    #[Test]
    public function an_invoice_inherits_its_own_folios_city_ledger_account_never_the_others(): void
    {
        $account = $this->makeAccount();
        $this->makeClosedFolioWithCharge(30000, $account->id);
        $this->makeClosedFolioWithCharge(10000, null);

        $invoices = app(ConsolidateFolioIntoInvoiceAction::class)->execute($this->reservation->fresh(), self::ACTOR_ID);

        $cityInvoice = collect($invoices)->first(fn (Invoice $i) => $i->city_ledger_account_id !== null);
        $guestInvoice = collect($invoices)->first(fn (Invoice $i) => $i->city_ledger_account_id === null);

        $this->assertNotNull($cityInvoice);
        $this->assertNotNull($guestInvoice);
        $this->assertSame($account->id, $cityInvoice->city_ledger_account_id);
        $this->assertSame(
            now()->addDays(45)->toDateString(),
            $cityInvoice->due_at->toDateString(),
        );
    }

    #[Test]
    public function billing_to_the_account_recomputes_its_balance(): void
    {
        $account = $this->makeAccount();
        $this->makeClosedFolioWithCharge(30000, $account->id);

        app(ConsolidateFolioIntoInvoiceAction::class)->execute($this->reservation->fresh(), self::ACTOR_ID);

        $this->assertGreaterThan(0.0, (float) $account->fresh()->balance);
    }

    #[Test]
    public function refuses_to_exceed_the_credit_limit_without_an_override_and_creates_nothing(): void
    {
        $account = $this->makeAccount(creditLimit: '100.00');
        $this->makeClosedFolioWithCharge(3000000, $account->id); // 30 000 XAF, well over the 100 limit

        $this->expectException(CreditLimitExceededException::class);

        try {
            app(ConsolidateFolioIntoInvoiceAction::class)->execute($this->reservation->fresh(), self::ACTOR_ID);
        } finally {
            // Nothing survives — the whole DB transaction, including the invoice, rolls back.
            $this->assertSame(0, Invoice::query()->count());
        }
    }

    #[Test]
    public function an_override_reason_allows_exceeding_the_limit(): void
    {
        $account = $this->makeAccount(creditLimit: '100.00');
        $this->makeClosedFolioWithCharge(3000000, $account->id);

        $invoices = app(ConsolidateFolioIntoInvoiceAction::class)->execute(
            $this->reservation->fresh(),
            self::ACTOR_ID,
            'Validé par le directeur financier malgré le dépassement.',
        );

        $this->assertCount(1, $invoices);
    }
}
