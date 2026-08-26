<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Reservation;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Reservation\Actions\CreateReservationAction;
use App\Domain\Reservation\Actions\Inputs\CreateReservationInput;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Support\Lamport\LamportClock;
use App\Support\Tenancy\Contracts\TenancyContext;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Redis\Connection as RedisConnection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Unit tests for {@see CreateReservationAction}.
 *
 * Validates the contract that every endpoint depends on:
 *   - one master row + one default line per create
 *   - idempotency_key deduplication
 *   - Lamport allocation always present
 *   - DRAFT initial state
 */
final class CreateReservationActionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Chantier 5, Lot 7 — `LamportClock` est `final` : Mockery ne
        // peut plus produire un double injectable à sa place (même
        // défaut que `MaintenanceTicketApiTest`/`LamportCounterTest`,
        // jamais exécuté depuis que la classe est devenue `final`).
        // Vraie instance, adossée à un redis/db factices déterministes.
        $counter = 41;
        $redis = Mockery::mock(RedisConnection::class);
        $redis->shouldReceive('incr')->andReturnUsing(static function () use (&$counter): int {
            return ++$counter;
        });
        $redis->shouldReceive('get')->andReturnNull();
        $redis->shouldReceive('set')->andReturnNull();
        $redis->shouldReceive('incrby')->andReturnUsing(static function (string $key, int $by) use (&$counter): int {
            $counter += $by;
            return $counter;
        });
        $db = Mockery::mock(ConnectionInterface::class);
        $this->app->instance(LamportClock::class, new LamportClock('test-lamport', $db, $redis));

        $this->app->instance('tenancy.disabled', true);
    }

    /**
     * Bind a TenancyContext that returns the given establishment_id.
     * The CreateReservationAction reads this to populate reservation rows.
     */
    private function bindTenancyContext(string $establishmentId): void
    {
        $context = Mockery::mock(TenancyContext::class);
        $context->shouldReceive('currentEstablishmentId')->andReturn($establishmentId);
        $context->shouldReceive('currentTerminalId')->andReturn(null);
        $context->shouldReceive('currentUserId')->andReturn(null);
        $this->app->instance(TenancyContext::class, $context);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[Test]
    public function creates_master_with_one_default_line(): void
    {
        $establishment = Establishment::factory()->create();
        $this->bindTenancyContext($establishment->id);

        $input = new CreateReservationInput(
            reference: 'RES-2026-00001',
            source: 'DIRECT',
            channel: null,
            guest_id: null,
            partner_id: null,
            guest_full_name: 'Jean Dupont',
            guest_email: 'jean@example.com',
            guest_phone: '+33612345678',
            guest_locale: 'fr-FR',
            guest_country_code: 'FR',
            check_in_date: CarbonImmutable::parse('2026-08-01'),
            check_out_date: CarbonImmutable::parse('2026-08-04'),
            adults: 2,
            children: 0,
            infants: 0,
            room_category_id: null,
            rate_plan_id: null,
            currency: 'EUR',
            special_requests: 'Late check-in',
            metadata: [],
            created_by_user_id: null,
            created_offline: false,
            terminal_id: null,
            idempotency_key: null,
            lamport_seq: 0,
        );

        $reservation = app(CreateReservationAction::class)->execute($input);

        $this->assertSame(ReservationStatus::DRAFT, $reservation->statusEnum());
        $this->assertSame('RES-2026-00001', $reservation->reference);
        $this->assertSame(3, $reservation->nights);   // 2026-08-01 → 2026-08-04
        $this->assertTrue($reservation->is_master);
        $this->assertSame($establishment->id, $reservation->establishment_id);
        $this->assertGreaterThanOrEqual(42, $reservation->lamport_seq);

        $this->assertCount(1, $reservation->lines);
        $line = $reservation->lines->first();
        $this->assertNull($line->room_id, 'New line must have no room assigned.');
        $this->assertSame('EXPECTED', $line->status);
        $this->assertSame(3, $line->nights);
    }

    #[Test]
    public function idempotency_key_returns_existing_reservation(): void
    {
        $establishment = Establishment::factory()->create();
        $this->bindTenancyContext($establishment->id);
        $idem = '11111111-1111-7111-8111-111111111111';

        $input = $this->makeInput($establishment->id, idempotency_key: $idem);
        $first = app(CreateReservationAction::class)->execute($input);
        $second = app(CreateReservationAction::class)->execute($input);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Reservation::query()->where('idempotency_key', $idem)->count());
    }

    #[Test]
    public function different_idempotency_keys_create_distinct_rows(): void
    {
        $establishment = Establishment::factory()->create();
        $this->bindTenancyContext($establishment->id);

        $a = app(CreateReservationAction::class)->execute(
            $this->makeInput($establishment->id, idempotency_key: '11111111-1111-7111-8111-111111111111'),
        );
        $b = app(CreateReservationAction::class)->execute(
            $this->makeInput($establishment->id, idempotency_key: '22222222-2222-7222-8222-222222222222'),
        );

        $this->assertNotSame($a->id, $b->id);
        $this->assertSame(2, Reservation::query()->count());
    }

    private function makeInput(string $establishmentId, ?string $idempotency_key = null): CreateReservationInput
    {
        return new CreateReservationInput(
            reference: 'RES-' . strtoupper(bin2hex(random_bytes(3))),
            source: 'DIRECT',
            channel: null,
            guest_id: null,
            partner_id: null,
            guest_full_name: 'Guest',
            guest_email: null,
            guest_phone: null,
            guest_locale: 'fr-FR',
            guest_country_code: 'FR',
            check_in_date: CarbonImmutable::parse('2026-08-01'),
            check_out_date: CarbonImmutable::parse('2026-08-03'),
            adults: 1,
            children: 0,
            infants: 0,
            room_category_id: null,
            rate_plan_id: null,
            currency: 'EUR',
            special_requests: null,
            metadata: [],
            created_by_user_id: null,
            created_offline: false,
            terminal_id: null,
            idempotency_key: $idempotency_key,
            lamport_seq: 0,
        );
    }
}
