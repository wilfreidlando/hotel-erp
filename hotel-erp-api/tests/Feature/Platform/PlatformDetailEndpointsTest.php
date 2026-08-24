<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Support\Enums\SupportAuthorKind;
use App\Domain\Support\Models\SupportMessage;
use App\Domain\Support\Models\SupportTicket;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Subscription\Models\SubscriptionInvoice;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tests d'intégration des endpoints de détail plateforme.
 *
 * Couvre les 4 endpoints ajoutés au chantier Portail Plateforme :
 *   - Group detail
 *   - Tenant detail
 *   - Invoice detail
 *   - Support ticket detail
 *
 * Vérifie :
 *   - Réponse 200 pour le super_admin
 *   - Présence des champs métier-clés (subscription courante, metrics)
 *   - 404 quand l'id n'existe pas
 *   - 403 quand l'appelant n'est pas super_admin
 */
final class PlatformDetailEndpointsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function group_detail_renvoie_abonnement_et_metrics(): void
    {
        $admin = $this->creerSuperAdmin();

        $group = Group::factory()->create([
            'name' => 'Test Group',
            'country_code' => 'CM',
            'status' => 'active',
        ]);
        $plan = $this->creerPlanStarter();
        Subscription::create([
            'group_id' => $group->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'current_period_starts_at' => now()->subDays(10),
            'current_period_ends_at' => now()->addDays(20),
        ]);

        Sanctum::actingAs($admin, [], 'sanctum');

        $this->getJson("/api/v1/platform/groups/{$group->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $group->id)
            ->assertJsonPath('data.name', 'Test Group')
            ->assertJsonPath('data.current_subscription.status', 'active')
            ->assertJsonStructure([
                'data' => [
                    'id', 'name', 'legal_name', 'status',
                    'current_subscription' => ['id', 'plan', 'status', 'mrr', 'currency'],
                    'metrics' => ['establishments_count', 'users_count', 'rooms_count'],
                    'establishments' => [],
                    'members' => [],
                    'recent_invoices' => [],
                ],
            ]);
    }

    #[Test]
    public function group_detail_renvoie_404_si_groupe_inexistant(): void
    {
        Sanctum::actingAs($this->creerSuperAdmin(), [], 'sanctum');

        $this->getJson('/api/v1/platform/groups/00000000-0000-0000-0000-000000000000')
            ->assertNotFound();
    }

    #[Test]
    public function tenant_detail_renvoie_metrics(): void
    {
        $admin = $this->creerSuperAdmin();
        $group = Group::factory()->create(['country_code' => 'CM']);
        $etablissement = Establishment::factory()->create([
            'group_id' => $group->id,
            'name' => 'Hotel Test',
            'currency' => 'XAF',
            'status' => 'active',
        ]);

        Sanctum::actingAs($admin, [], 'sanctum');

        // Le préfixe URL reste `tenants` (convention SaaS) ; le code
        // et les ressources parlent d'établissement.
        $this->getJson("/api/v1/platform/tenants/{$etablissement->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $etablissement->id)
            ->assertJsonPath('data.currency', 'XAF')
            ->assertJsonStructure([
                'data' => [
                    'id', 'name', 'currency', 'group_id', 'group_name',
                    'metrics' => ['rooms_total', 'rooms_occupied', 'occupancy_pct', 'active_users'],
                ],
            ]);
    }

    #[Test]
    public function invoice_detail_renvoie_group_et_plan(): void
    {
        $admin = $this->creerSuperAdmin();
        $group = Group::factory()->create(['country_code' => 'CM']);
        $plan = $this->creerPlanStarter();
        $sub = Subscription::create([
            'group_id' => $group->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'current_period_starts_at' => now()->subDays(15),
            'current_period_ends_at' => now()->addDays(15),
        ]);
        $inv = SubscriptionInvoice::create([
            'subscription_id' => $sub->id,
            'number' => 'INV-TEST-001',
            'period_start' => now()->subDays(15)->toDateString(),
            'period_end' => now()->addDays(15)->toDateString(),
            'subtotal' => '450000.0000',
            'tax' => '0.0000',
            'total' => '450000.0000',
            'currency' => 'XAF',
            'status' => 'paid',
            'issued_at' => now(),
            'due_at' => now()->addDays(15),
            'paid_at' => now(),
            'payment_method' => 'mobile_money',
            'line_items' => [['label' => 'Abonnement Starter', 'quantity' => 1, 'unit_price' => '450000.00', 'total' => '450000.00']],
        ]);

        Sanctum::actingAs($admin, [], 'sanctum');

        $this->getJson("/api/v1/platform/billing/invoices/{$inv->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $inv->id)
            ->assertJsonPath('data.number', 'INV-TEST-001')
            ->assertJsonPath('data.group_id', $group->id)
            ->assertJsonPath('data.plan_name', 'Starter')
            ->assertJsonPath('data.status', 'paid');
    }

    #[Test]
    public function support_ticket_detail_renvoie_conversation(): void
    {
        $admin = $this->creerSuperAdmin();
        $group = Group::factory()->create();
        $client = User::factory()->create(['email' => 'client@test.local']);
        $ticket = SupportTicket::create([
            'group_id' => $group->id,
            'created_by_user_id' => $client->id,
            'subject' => 'Test ticket',
            'category' => 'bug',
            'priority' => 'normal',
            'status' => 'open',
        ]);
        SupportMessage::create([
            'ticket_id' => $ticket->id,
            'author_user_id' => $client->id,
            'author_kind' => SupportAuthorKind::CUSTOMER,
            'body' => 'Mon message initial',
            'is_internal_note' => false,
        ]);

        Sanctum::actingAs($admin, [], 'sanctum');

        $this->getJson("/api/v1/platform/support/tickets/{$ticket->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $ticket->id)
            ->assertJsonPath('data.subject', 'Test ticket')
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.messages.0.body', 'Mon message initial')
            ->assertJsonPath('data.messages.0.author_kind', 'customer');
    }

    #[Test]
    public function detail_endpoints_interdits_hors_plateforme(): void
    {
        // Un user exploitation ne doit pas pouvoir consulter le
        // détail plateforme — invariant clé de la séparation
        // structurelle des portails (P5).
        $exploitant = User::factory()->create([
            'email' => 'reception@test.local',
            'is_platform_admin' => false,
        ]);

        Sanctum::actingAs($exploitant, [], 'sanctum');

        $this->getJson('/api/v1/platform/groups/00000000-0000-0000-0000-000000000000')
            ->assertForbidden();
        $this->getJson('/api/v1/platform/tenants/00000000-0000-0000-0000-000000000000')
            ->assertForbidden();
    }

    /**
     * Crée un super_admin plateforme avec son UserRole dans le
     * périmètre plateforme (group_id ET establishment_id NULL).
     *
     * Le catalogue de rôles/permissions est semé au préalable :
     * sans lui, `require.permission:platform.support.ticket.read`
     * échoue (PERMISSION_DENIED) car PermissionChecker lit
     * `role_permissions` en base — il n'y a aucun bypass pour
     * super_admin dans le moteur (ADR-0032).
     */
    private function creerSuperAdmin(): User
    {
        $this->seed(RoleAndPermissionCatalogSeeder::class);

        $admin = User::factory()->create([
            'email' => 'admin@test.local',
            'is_platform_admin' => true,
            'vendor_role' => VendorRole::SUPER_ADMIN->value,
        ]);
        $role = Role::query()
            ->where('slug', VendorRole::SUPER_ADMIN->value)
            ->where('scope', 'platform')
            ->firstOrFail();
        UserRole::create([
            'user_id' => $admin->id,
            'role_id' => $role->id,
            'group_id' => null,
            'establishment_id' => null,
            'granted_at' => now(),
        ]);

        return $admin;
    }

    private function creerPlanStarter(): Plan
    {
        return Plan::query()->firstOrCreate(
            ['code' => 'starter-detail-test'],
            [
                'name' => 'Starter',
                'status' => Plan::STATUS_ACTIVE,
                'billing_period' => Plan::PERIOD_MONTHLY,
                'price' => 450_000,
                'currency' => 'XAF',
                'overage_policy' => 'block',
                'trial_days' => 14,
                'is_public' => true,
                'sort_order' => 1,
            ],
        );
    }
}
