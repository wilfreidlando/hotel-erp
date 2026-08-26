<?php

declare(strict_types=1);

use App\Domain\Billing\Models\Payment;
use App\Domain\Configuration\Models\Currency;
use App\Domain\Configuration\Models\PaymentMethod;
use App\Domain\Folio\Models\Folio;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Settlement\Exceptions\InactivePaymentMethodException;
use App\Domain\Settlement\Exceptions\UnresolvedSettlementTargetException;
use App\Domain\Settlement\Services\SettlementService;
use App\Domain\Settlement\ValueObjects\PaymentLine;
use App\Domain\Settlement\ValueObjects\SettlementChannel;
use App\Domain\Settlement\ValueObjects\SettlementContext;
use App\Domain\Settlement\ValueObjects\SettlementSource;
use Database\Factories\Domain\Establishment\Models\EstablishmentFactory;
use Database\Factories\Domain\Pos\Models\PosItemFactory;
use Database\Factories\Domain\Pos\Models\PosSaleFactory;
use Database\Factories\PaymentMethodFactory;
use Database\Factories\Domain\Folio\Models\FolioFactory;

// Pest bootstrap loads Tests\TestCase via Pest.php; we don't redeclare it
// here to avoid the "TestCase already used" conflict that some other
// tests in tests/Unit/Domain trigger.

beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    \DB::statement("SET app.bypass_rls = 'true'");
});

it('settles a direct cash payment with rounding to multiple of 25', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);
    $sale = PosSaleFactory::new()->create([
        'establishment_id' => $establishment->id,
        'channel' => 'DIRECT',
        'currency' => 'XAF',
        'total' => 7223,
    ]);

    PaymentMethodFactory::new()->create([
        'establishment_id' => $establishment->id,
        'code' => 'cash',
        'is_active' => true,
    ]);

    // 7223 XAF → rounds to 7225 (D-032), adjustment +2 cents
    $ctx = new SettlementContext(
        source: SettlementSource::POS_SALE,
        sourceId: $sale->id,
        establishmentId: $establishment->id,
        channel: SettlementChannel::DIRECT,
        currency: 'XAF',
    );

    $payment = app(SettlementService::class)->settle($ctx, new PaymentLine(
        method: 'cash',
        amount: 7223.0,
        idempotencyKey: 'rounding-test-1',
    ));

    expect((float) $payment->amount)->toBe(7225.0)
        ->and($payment->kind)->toBe('STANDALONE_CASH')
        ->and($payment->currency)->toBe('XAF');

    $sale->refresh();
    // 7223 → 7225 = +2 cents d'arrondi accumulés (D-032).
    expect($sale->rounding_adjustment_cents)->toBe(200);
});

it('decrements the folio balance when settling ROOM_CHARGE (closes F1)', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);
    $folio = FolioFactory::new()->create([
        'establishment_id' => $establishment->id,
        'balance_cents' => 0,
        'status' => 'OPEN',
    ]);
    $sale = PosSaleFactory::new()->create([
        'establishment_id' => $establishment->id,
        'channel' => 'ROOM_CHARGE',
        'folio_id' => $folio->id,
        'currency' => 'XAF',
    ]);

    PaymentMethodFactory::new()->create([
        'establishment_id' => $establishment->id,
        'code' => 'cash',
        'is_active' => true,
    ]);

    $ctx = new SettlementContext(
        source: SettlementSource::POS_SALE,
        sourceId: $sale->id,
        establishmentId: $establishment->id,
        channel: SettlementChannel::ROOM_CHARGE,
        currency: 'XAF',
        folioId: $folio->id,
        actorUserId: 'test-actor',
    );

    $payment = app(SettlementService::class)->settle($ctx, new PaymentLine(
        method: 'cash',
        amount: 5000.0,
        idempotencyKey: 'room-charge-1',
    ));

    $folio->refresh();
    expect($folio->balance_cents)->toBe(500000) // 5000 XAF in cents
        ->and((float) $payment->amount)->toBe(5000.0);

    // Verify the FolioPayment junction was created
    $linkExists = \App\Domain\Folio\Models\FolioPayment::query()
        ->where('folio_id', $folio->id)
        ->where('payment_id', $payment->id)
        ->exists();
    expect($linkExists)->toBeTrue();
});

it('rejects an inactive payment method (M6-É9 fix)', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);
    $sale = PosSaleFactory::new()->create([
        'establishment_id' => $establishment->id,
        'channel' => 'DIRECT',
        'currency' => 'XAF',
    ]);

    // Configure only `card`, not `cash`
    PaymentMethodFactory::new()->create([
        'establishment_id' => $establishment->id,
        'code' => 'card',
        'is_active' => true,
    ]);

    $ctx = new SettlementContext(
        source: SettlementSource::POS_SALE,
        sourceId: $sale->id,
        establishmentId: $establishment->id,
        channel: SettlementChannel::DIRECT,
        currency: 'XAF',
    );

    expect(fn () => app(SettlementService::class)->settle($ctx, new PaymentLine(
        method: 'cash',
        amount: 1000.0,
        idempotencyKey: 'reject-1',
    )))->toThrow(InactivePaymentMethodException::class);
});

it('rejects an unrecognised currency (no hardcoded EUR fallback)', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);
    $sale = PosSaleFactory::new()->create([
        'establishment_id' => $establishment->id,
        'channel' => 'DIRECT',
        'currency' => 'XAF',
    ]);

    PaymentMethodFactory::new()->create([
        'establishment_id' => $establishment->id,
        'code' => 'cash',
        'is_active' => true,
    ]);

    $ctx = new SettlementContext(
        source: SettlementSource::POS_SALE,
        sourceId: $sale->id,
        establishmentId: $establishment->id,
        channel: SettlementChannel::DIRECT,
        currency: 'ZZZ', // ISO 4217 unrecognised code
    );

    expect(fn () => app(SettlementService::class)->settle($ctx, new PaymentLine(
        method: 'cash',
        amount: 1000.0,
    )))->toThrow(UnresolvedSettlementTargetException::class);
});

it('does not accumulate rounding adjustment when amount is already a multiple', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);
    $sale = PosSaleFactory::new()->create([
        'establishment_id' => $establishment->id,
        'channel' => 'DIRECT',
        'currency' => 'XAF',
    ]);

    PaymentMethodFactory::new()->create([
        'establishment_id' => $establishment->id,
        'code' => 'cash',
        'is_active' => true,
    ]);

    $ctx = new SettlementContext(
        source: SettlementSource::POS_SALE,
        sourceId: $sale->id,
        establishmentId: $establishment->id,
        channel: SettlementChannel::DIRECT,
        currency: 'XAF',
    );

    app(SettlementService::class)->settle($ctx, new PaymentLine(
        method: 'cash',
        amount: 5000.0, // already a multiple of 25
    ));

    $sale->refresh();
    expect($sale->rounding_adjustment_cents)->toBe(0);
});

it('idempotency: same key returns the existing payment without creating a duplicate', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);
    $sale = PosSaleFactory::new()->create([
        'establishment_id' => $establishment->id,
        'channel' => 'DIRECT',
        'currency' => 'XAF',
    ]);

    PaymentMethodFactory::new()->create([
        'establishment_id' => $establishment->id,
        'code' => 'cash',
        'is_active' => true,
    ]);

    $ctx = new SettlementContext(
        source: SettlementSource::POS_SALE,
        sourceId: $sale->id,
        establishmentId: $establishment->id,
        channel: SettlementChannel::DIRECT,
        currency: 'XAF',
    );

    $first = app(SettlementService::class)->settle($ctx, new PaymentLine(
        method: 'cash',
        amount: 5000.0,
        idempotencyKey: 'idem-1',
    ));

    $second = app(SettlementService::class)->settle($ctx, new PaymentLine(
        method: 'cash',
        amount: 5000.0,
        idempotencyKey: 'idem-1',
    ));

    expect($second->id)->toBe($first->id);

    // Only one Payment row was created.
    $count = Payment::query()->where('idempotency_key', 'idem-1')->count();
    expect($count)->toBe(1);
});
