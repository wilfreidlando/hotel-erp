<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Reservation;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Guest\Models\Guest;
use App\Domain\Reservation\Actions\EnsureGuestNotBlacklistedAction;
use App\Domain\Reservation\Exceptions\BlacklistedGuestException;
use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Module 9 — M9-26/M9-27 : « Le statut liste noire du client est
 * vérifié automatiquement à la création de toute réservation [...]
 * La réservation d'un client en liste noire exige une validation
 * managériale explicite, tracée ».
 *
 * Tests {@see EnsureGuestNotBlacklistedAction} in isolation — no
 * HTTP, no routing, no RBAC (the role gate lives in
 * `CreateReservationRequest::authorize()`, covered separately by
 * `tests/Feature/Api/V1/Reservation/ReservationBlacklistTest.php`).
 */
final class EnsureGuestNotBlacklistedActionTest extends TestCase
{
    use RefreshDatabase;

    private const string ACTOR_ID = '0197a1c2-3333-7000-8000-000000000003';

    private const string WAIVING_ACTOR_ID = '0197a1c2-4444-7000-8000-000000000004';

    private Establishment $establishment;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement("SET app.bypass_rls = 'true'");

        $group = Group::factory()->create();
        $this->establishment = Establishment::factory()->create(['group_id' => $group->id]);
        $this->bindTenancyContext($this->establishment->id);
    }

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

    private function makeGuest(?string $blacklistStatus): Guest
    {
        return Guest::factory()->forEstablishment($this->establishment)->create([
            'blacklist_status' => $blacklistStatus,
        ]);
    }

    #[Test]
    public function no_guest_id_is_a_no_op(): void
    {
        $result = app(EnsureGuestNotBlacklistedAction::class)->execute(null, self::ACTOR_ID, null);

        $this->assertNull($result);
    }

    #[Test]
    public function guest_not_blacklisted_is_a_no_op(): void
    {
        $guest = $this->makeGuest(null);

        $result = app(EnsureGuestNotBlacklistedAction::class)->execute($guest->id, self::ACTOR_ID, null);

        $this->assertNull($result);
    }

    #[Test]
    public function blacklisted_guest_without_waiver_reason_is_refused(): void
    {
        $guest = $this->makeGuest(Guest::BLACKLIST_ACTIVE);

        $this->expectException(BlacklistedGuestException::class);

        app(EnsureGuestNotBlacklistedAction::class)->execute($guest->id, self::ACTOR_ID, null);
    }

    #[Test]
    public function blank_waiver_reason_is_treated_as_no_waiver(): void
    {
        $guest = $this->makeGuest(Guest::BLACKLIST_ACTIVE);

        $this->expectException(BlacklistedGuestException::class);

        app(EnsureGuestNotBlacklistedAction::class)->execute($guest->id, self::ACTOR_ID, '   ');
    }

    #[Test]
    public function blacklisted_guest_with_waiver_reason_returns_a_traced_derogation(): void
    {
        $guest = $this->makeGuest(Guest::BLACKLIST_ACTIVE);

        $result = app(EnsureGuestNotBlacklistedAction::class)->execute(
            $guest->id,
            self::WAIVING_ACTOR_ID,
            'Client connu de la direction, séjour ponctuel accepté.',
        );

        $this->assertNotNull($result);
        $this->assertSame(self::WAIVING_ACTOR_ID, $result['waived_by_user_id']);
        $this->assertSame('Client connu de la direction, séjour ponctuel accepté.', $result['reason']);
        $this->assertNotNull($result['waived_at']);
    }

    #[Test]
    public function guest_from_another_establishment_is_treated_as_not_found(): void
    {
        $otherGroup = Group::factory()->create();
        $otherEstablishment = Establishment::factory()->create(['group_id' => $otherGroup->id]);
        $foreignGuest = Guest::factory()
            ->forEstablishment($otherEstablishment)
            ->create(['blacklist_status' => Guest::BLACKLIST_ACTIVE]);

        // `Tests\TestCase::setUp()` binds `tenancy.disabled = true` so
        // ordinary factory-driven tests don't need a TenancyContext at
        // all — which would make `BelongsToTenant`'s global scope a
        // no-op here and defeat the very isolation this test exists to
        // prove. Re-enable it for this assertion only, matching how
        // the scope actually runs outside tests (never disabled).
        $this->app->instance('tenancy.disabled', false);

        // The current tenancy context is still $this->establishment —
        // a guest_id from a different establishment must never leak
        // its blacklist flag across the tenant boundary (M9-28).
        $result = app(EnsureGuestNotBlacklistedAction::class)->execute($foreignGuest->id, self::ACTOR_ID, null);

        $this->assertNull($result);
    }
}
