<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Billing;

use App\Domain\Billing\Actions\Inputs\CreatePaymentInput;
use App\Domain\Billing\Actions\RecordPaymentAction;
use App\Domain\Billing\Actions\RefundPaymentAction;
use App\Domain\Billing\Exceptions\PaymentNotRefundableException;
use App\Domain\Billing\Models\Payment;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Folio\Actions\Inputs\OpenFolioInput;
use App\Domain\Folio\Actions\Inputs\PostChargeInput;
use App\Domain\Folio\Actions\Inputs\PostPaymentInput;
use App\Domain\Folio\Actions\OpenFolioAction;
use App\Domain\Folio\Actions\PostChargeAction;
use App\Domain\Folio\Actions\PostPaymentAction;
use App\Domain\Folio\Enums\FolioChargeSource;
use App\Domain\Folio\Models\Folio;
use App\Domain\Guest\Models\Guest;
use App\Domain\Identity\Models\User;
use App\Domain\Reservation\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 30 — remplace la mutation destructrice de l'ancien
 * `BillingController::refundPayment()` par une écriture de fait
 * (nouvelle ligne `kind=REFUND`, paiement d'origine jamais muté).
 *
 * M30-É16 — un second défaut trouvé après coup : le remboursement
 * d'un paiement ciblant un folio ne relevait jamais son solde dû
 * (`RecordPaymentAction` seule ne touche jamais `Folio.balance_cents`,
 * seule `PostPaymentAction` le fait). Ce test prouve les deux à la
 * fois : le fait (nouvelle ligne) et le solde (relevé correctement).
 */
final class RefundPaymentActionTest extends TestCase
{
    use RefreshDatabase;

    private Establishment $establishment;
    private Folio $folio;
    private User $user;
    private Payment $settlement;

    protected function setUp(): void
    {
        parent::setUp();
        $group = Group::factory()->create();
        $this->establishment = Establishment::factory()->create(['group_id' => $group->id]);
        $this->user = User::factory()->create();
        $guest = Guest::factory()->create(['establishment_id' => $this->establishment->id]);
        $reservation = Reservation::factory()->create([
            'establishment_id' => $this->establishment->id,
            'guest_id' => $guest->id,
        ]);

        $this->folio = app(OpenFolioAction::class)->execute(new OpenFolioInput(
            establishment_id: $this->establishment->id,
            reservation_id: $reservation->id,
            guest_id: $guest->id,
            currency: 'XAF',
            opened_by_user_id: $this->user->id,
        ));

        // Une charge de 10 000 XAF, puis un règlement intégral —
        // solde à zéro avant remboursement.
        app(PostChargeAction::class)->execute(new PostChargeInput(
            folio_id: $this->folio->id,
            description: 'Nuitée',
            unit_price_cents: 1000000,
            quantity: 1,
            tax_id: null,
            source: FolioChargeSource::ROOM_CHARGE,
            source_reference: null,
            source_refs: [],
            posted_by_user_id: $this->user->id,
            idempotency_key: null,
        ));

        $settlement = app(RecordPaymentAction::class)->execute(new CreatePaymentInput(
            establishment_id: $this->establishment->id,
            method: Payment::METHOD_CASH,
            amount: '10000.00',
            currency: 'XAF',
            folio_id: $this->folio->id,
            kind: Payment::KIND_SETTLEMENT,
            received_by_user_id: $this->user->id,
        ));
        app(PostPaymentAction::class)->execute(new PostPaymentInput(
            folio_id: $this->folio->id,
            payment_id: $settlement->id,
            amount_cents: 1000000,
            currency: 'XAF',
            posted_by_user_id: $this->user->id,
        ));

        $this->settlement = $settlement;
    }

    #[Test]
    public function refunding_a_folio_targeted_payment_raises_the_folios_due_balance_back_up(): void
    {
        $this->assertSame(0, $this->folio->fresh()->balance_cents);

        $refund = app(RefundPaymentAction::class)->execute(
            $this->settlement,
            'Client insatisfait',
            $this->user->id,
        );

        $this->assertSame(Payment::KIND_REFUND, $refund->kind);
        $this->assertSame('-10000.00', (string) $refund->amount);

        // Le paiement d'origine ne bouge jamais — écrire un fait, jamais un solde.
        $this->assertSame(Payment::STATUS_CAPTURED, $this->settlement->fresh()->status);
        $this->assertSame('10000.00', (string) $this->settlement->fresh()->amount);

        // M30-É16 — le solde dû redevient 10 000 XAF (le règlement remboursé
        // n'éteint plus la charge d'origine).
        $this->assertSame(1000000, $this->folio->fresh()->balance_cents);
    }

    #[Test]
    public function refuses_to_refund_a_payment_that_is_not_captured(): void
    {
        $this->settlement->update(['status' => Payment::STATUS_REFUNDED]);

        $this->expectException(PaymentNotRefundableException::class);

        app(RefundPaymentAction::class)->execute(
            $this->settlement->fresh(),
            'Motif',
            $this->user->id,
        );
    }
}
