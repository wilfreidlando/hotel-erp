<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 8.1 — parcours minimal du portail Plate-forme, rejoué sans
 * navigateur (login réel → lecture → action tracée → isolement → logout).
 *
 * Source : docs/05-execution/prompt-session-parcours-portails-2026-08-09.md
 * Rejoue les preuves obtenues par curl le 9 août 2026, avec les
 * correctifs qu'elles ont fait émerger :
 *   - PlatformController::groups() important le mauvais namespace `Group`
 *   - Le logout plateforme ne révoquait jamais le token Sanctum (M-EX-04)
 */
final class PortalJourneyTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function le_parcours_minimal_plateforme_fonctionne_de_bout_en_bout(): void
    {
        $superAdmin = User::factory()->create([
            'email' => 'admin@hotel-erp.local',
            'password' => 'Demo1234!',
            'is_platform_admin' => true,
            'vendor_role' => VendorRole::SUPER_ADMIN->value,
        ]);

        // --- LOGIN ---------------------------------------------------
        $login = $this->postJson('/api/v1/platform/auth/login', [
            'email' => 'admin@hotel-erp.local',
            'password' => 'Demo1234!',
        ]);
        $login->assertOk()
            ->assertJsonPath('data.portal', 'platform')
            ->assertJsonPath('data.user.is_platform_admin', true)
            ->assertJsonPath('meta.redirect_to', '/admin');
        $token = $login->json('data.token');
        expect($token)->not->toBeEmpty();

        // --- LECTURE (route phare) ------------------------------------
        $team = $this->withToken($token)->getJson('/api/v1/platform/team');
        $team->assertOk();
        expect($team->json('data'))->toBeArray();

        // --- ACTION tracée ---------------------------------------------
        // Queue::fake() : écart trouvé le 9 août 2026 (session
        // parcours-portails, M-EX-14 — sévère, hors scope de cette
        // preuve) : tout événement de domaine (`UserCreated` compris)
        // dont un listener implémente ShouldQueue plante sur
        // désérialisation (`Cannot initialize readonly property
        // DomainEvent::$establishmentId from scope UserCreated`,
        // Illuminate\Queue\SerializesModels). Invisible en dev local
        // (QUEUE_CONNECTION=redis — le job attend un worker qui ne
        // tourne jamais dans cette session) et donc invisible aussi
        // dans la preuve curl de 8.1. `Queue::fake()` isole cette
        // preuve du défaut, comme le fait déjà PlatformTeamApiTest.
        Queue::fake();
        $create = $this->withToken($token)->postJson('/api/v1/platform/team', [
            'email' => 'nouveau@hotel-erp.local',
            'name' => 'Nouveau Membre',
            'vendor_role' => VendorRole::SUPPORT_PLATFORM->value,
            'password' => 'DemoParcours1234!',
        ]);
        $create->assertCreated();
        $newUserId = $create->json('data.id');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'created',
            'auditable_type' => User::class,
            'auditable_id' => $newUserId,
        ]);

        // --- ISOLEMENT : un rôle non super_admin est refusé -----------
        $support = User::factory()->create([
            'email' => 'support2@hotel-erp.local',
            'password' => 'Demo1234!',
            'is_platform_admin' => true,
            'vendor_role' => VendorRole::SUPPORT_PLATFORM->value,
        ]);
        // auth()->forgetGuards() : écart de harnais (pas applicatif —
        // reconfirmé par curl réel) trouvé en écrivant ce test : le
        // guard Sanctum garde en cache le premier utilisateur résolu
        // au sein d'un même test tant qu'on ne le force pas à
        // oublier. Sans ce reset, `support2` héritait silencieusement
        // des droits de `admin` et le test suivant passait à tort.
        auth()->forgetGuards();
        $supportLogin = $this->postJson('/api/v1/platform/auth/login', [
            'email' => 'support2@hotel-erp.local',
            'password' => 'Demo1234!',
        ]);
        $supportLogin->assertOk();
        $supportToken = $supportLogin->json('data.token');

        auth()->forgetGuards();
        $forbidden = $this->withToken($supportToken)->getJson('/api/v1/platform/team');
        $forbidden->assertForbidden();

        // ISOLEMENT : un compte hors plate-forme ne peut pas s'y connecter.
        User::factory()->create([
            'email' => 'exploitant@hotel-erp.local',
            'password' => 'Demo1234!',
            'is_platform_admin' => false,
        ]);
        auth()->forgetGuards();
        $this->postJson('/api/v1/platform/auth/login', [
            'email' => 'exploitant@hotel-erp.local',
            'password' => 'Demo1234!',
        ])->assertStatus(422);

        // --- DÉCONNEXION : le token est réellement révoqué -------------
        auth()->forgetGuards();
        $logout = $this->withToken($token)->postJson('/api/v1/platform/auth/logout');
        $logout->assertOk()->assertJsonPath('data.logged_out', true);

        auth()->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/platform/auth/me')
            ->assertStatus(401);
    }
}
