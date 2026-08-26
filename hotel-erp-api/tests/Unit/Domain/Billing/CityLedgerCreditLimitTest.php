<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Billing;

use App\Domain\Billing\Actions\EnsureCreditLimitNotExceededAction;
use App\Domain\Billing\Exceptions\CreditLimitExceededException;
use App\Domain\Billing\Models\CityLedgerAccount;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Partner\Enums\PartnerType;
use App\Domain\Partner\Models\Partner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * ADR-0063 / M12-12 — un compte débiteur ne peut dépasser sa limite
 * de crédit sans validation de la direction financière.
 */
final class CityLedgerCreditLimitTest extends TestCase
{
    use RefreshDatabase;

    private const string ACTOR_ID = '0197b1c2-3333-7000-8000-000000000003';

    private Establishment $establishment;

    protected function setUp(): void
    {
        parent::setUp();
        $group = Group::factory()->create();
        $this->establishment = Establishment::factory()->create(['group_id' => $group->id]);
    }

    private function makeAccount(string $creditLimit, string $balance = '0.00'): CityLedgerAccount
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
            'balance' => $balance,
            'payment_terms_days' => 30,
            'is_active' => true,
        ]);
    }

    private function makeInvoice(CityLedgerAccount $account, string $total, string $status = Invoice::STATUS_ISSUED): Invoice
    {
        return Invoice::create([
            'number' => 'TEST-' . uniqid(),
            'establishment_id' => $this->establishment->id,
            'customer_id' => (string) Str::uuid(),
            'customer_kind' => 'GUEST',
            'customer_name' => 'Entreprise Test',
            'scope' => 'STAY',
            'currency' => 'XAF',
            'city_ledger_account_id' => $account->id,
            'subtotal' => $total,
            'tax_total' => 0,
            'total' => $total,
            'rounding_adjustment' => 0,
            'paid_amount' => 0,
            'balance' => $total,
            'status' => $status,
        ]);
    }

    #[Test]
    public function allows_a_charge_within_the_credit_limit(): void
    {
        $account = $this->makeAccount(creditLimit: '100000.00');

        $result = app(EnsureCreditLimitNotExceededAction::class)->execute(
            account: $account,
            additionalAmount: '50000.00',
            actorId: self::ACTOR_ID,
        );

        $this->assertNull($result);
    }

    #[Test]
    public function refuses_a_charge_that_would_exceed_the_limit_without_an_override(): void
    {
        $account = $this->makeAccount(creditLimit: '100000.00', balance: '80000.00');

        $this->expectException(CreditLimitExceededException::class);

        app(EnsureCreditLimitNotExceededAction::class)->execute(
            account: $account,
            additionalAmount: '50000.00',
            actorId: self::ACTOR_ID,
        );
    }

    #[Test]
    public function accepts_an_over_limit_charge_with_a_traced_override_reason(): void
    {
        $account = $this->makeAccount(creditLimit: '100000.00', balance: '80000.00');

        $result = app(EnsureCreditLimitNotExceededAction::class)->execute(
            account: $account,
            additionalAmount: '50000.00',
            actorId: self::ACTOR_ID,
            overrideReason: 'Client VIP, validé par la direction financière',
        );

        $this->assertNotNull($result);
        $this->assertSame(self::ACTOR_ID, $result['overridden_by_user_id']);
        $this->assertSame('Client VIP, validé par la direction financière', $result['reason']);
    }

    #[Test]
    public function recomputes_balance_as_the_sum_of_open_invoices_never_by_increment(): void
    {
        $account = $this->makeAccount(creditLimit: '1000000.00', balance: '999999.00');

        $open1 = $this->makeInvoice($account, '30000.00', Invoice::STATUS_ISSUED);
        $open2 = $this->makeInvoice($account, '20000.00', Invoice::STATUS_PARTIALLY_PAID);
        // Paid and cancelled invoices must NOT count toward the balance.
        $this->makeInvoice($account, '99999.00', Invoice::STATUS_PAID);
        $this->makeInvoice($account, '99999.00', Invoice::STATUS_CANCELLED);

        $account->recomputeBalance();

        $this->assertSame('50000.00', (string) $account->fresh()->balance);
    }
}
