<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Reservation;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Guest\Models\Guest;
use App\Domain\Guest\Models\GuestBlacklist;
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

    /**
     * Chantier 1 — la fiche client était globale à la plateforme et
     * portait une colonne `blacklist_status` unique. Depuis M24-É1/
     * M24-É2, le client appartient à un établissement et son statut
     * liste noire vit dans `guest_blacklists` (isolée par établissement
     * via `BelongsToTenant`) — `Guest::isBlacklisted()` lit cette table,
     * plus jamais `blacklist_status`. Ce test créait un guest avec
     * `blacklist_status` posée : la colonne existe encore en base mais
     * n'est plus lue par rien, donc 3 des 6 cas de ce fichier passaient
     * pour la mauvaise raison (le guest n'était en réalité jamais
     * blacklisté) — corrigé en créant une vraie ligne `guest_blacklists`.
     */
    private function makeGuest(bool $blacklisted = false): Guest
    {
        $guest = Guest::factory()->forEstablishment($this->establishment)->create();

        if ($blacklisted) {
            GuestBlacklist::factory()
                ->forGuest($guest)
                ->forEstablishment($this->establishment)
                ->create();
        }

        return $guest;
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
        $guest = $this->makeGuest();

        $result = app(EnsureGuestNotBlacklistedAction::class)->execute($guest->id, self::ACTOR_ID, null);

        $this->assertNull($result);
    }

    #[Test]
    public function blacklisted_guest_without_waiver_reason_is_refused(): void
    {
        $guest = $this->makeGuest(blacklisted: true);

        $this->expectException(BlacklistedGuestException::class);

        app(EnsureGuestNotBlacklistedAction::class)->execute($guest->id, self::ACTOR_ID, null);
    }

    #[Test]
    public function blank_waiver_reason_is_treated_as_no_waiver(): void
    {
        $guest = $this->makeGuest(blacklisted: true);

        $this->expectException(BlacklistedGuestException::class);

        app(EnsureGuestNotBlacklistedAction::class)->execute($guest->id, self::ACTOR_ID, '   ');
    }

    #[Test]
    public function blacklisted_guest_with_waiver_reason_returns_a_traced_derogation(): void
    {
        $guest = $this->makeGuest(blacklisted: true);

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
        $foreignGuest = Guest::factory()->forEstablishment($otherEstablishment)->create();
        GuestBlacklist::factory()
            ->forGuest($foreignGuest)
            ->forEstablishment($otherEstablishment)
            ->create();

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

    /**
     * Chantier 1 — preuve directement demandée par le chantier :
     * « un signalement de liste noire dans un établissement ne bloque
     * pas ailleurs ». Complète le cas précédent (guest_id inaccessible
     * cross-tenant) en prouvant, au niveau de la table elle-même, que
     * `guest_blacklists` est isolée par établissement : une entrée
     * active dans l'établissement A n'est jamais visible depuis le
     * contexte B, même en interrogeant directement le modèle.
     */
    #[Test]
    public function a_blacklist_entry_is_never_visible_from_another_establishments_context(): void
    {
        $otherGroup = Group::factory()->create();
        $otherEstablishment = Establishment::factory()->create(['group_id' => $otherGroup->id]);
        $foreignGuest = Guest::factory()->forEstablishment($otherEstablishment)->create();
        GuestBlacklist::factory()
            ->forGuest($foreignGuest)
            ->forEstablishment($otherEstablishment)
            ->create();

        $this->app->instance('tenancy.disabled', false);

        // Contexte courant : $this->establishment (pas $otherEstablishment).
        $visible = GuestBlacklist::query()->where('guest_id', $foreignGuest->id)->count();

        $this->assertSame(
            0,
            $visible,
            'V3-équivalent M24 : une entrée guest_blacklists de l\'établissement B '
            . 'est visible depuis le contexte A.',
        );
    }

    #[Test]
    public function a_lifted_blacklist_no_longer_blocks(): void
    {
        $guest = $this->makeGuest(blacklisted: true);
        GuestBlacklist::query()->where('guest_id', $guest->id)->update(['lifted_at' => now()]);

        $result = app(EnsureGuestNotBlacklistedAction::class)->execute($guest->id, self::ACTOR_ID, null);

        $this->assertNull($result);
    }
}
