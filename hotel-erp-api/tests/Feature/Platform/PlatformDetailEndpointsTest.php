<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use Illuminate\Foundation\Testing\RefreshDatabase;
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
 *
 * Les URLs complètes sont écrites inline dans chaque test pour
 * éviter le piège du `/platform/<id>` dans un commentaire PHP
 * (le slash ferme le bloc `*\/` prématurément).
 */
final class PlatformDetailEndpointsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function get_platform_group_detail_retourne_abonnement_et_metrics(): void
    {
        $admin = $this->creerSuperAdmin();

        // Crée un groupe + subscription active.
        $groupId = $this->postJson('/api/v1/platform/groups', [])->json(); // 404, juste pour fail-fast
        $group = \App\Domain\Establishment\Models\Group::factory()->create([
            'name' => 'Test Group',
            'country_code' => 'CM',
            'status' => 'active',
        ]);
        $plan = \App\Domain\Subscription\Models\Plan::firstOrCreate(
            ['code' => 'starter'],
            [
                'name' => 'Starter',
                'status' => 'active',
                'billing_period' => 'monthly',
                'price' => '450000.00',
                'currency' => 'XAF',
                'overage_policy' => 'block',
                'trial_days' => 14,
                'is_public' => true,
                'sort_order' => 1,
            ],
        );
        \App\Domain\Subscription\Models\Subscription::create([
            'group_id' => $group->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'current_period_starts_at' => now()->subDays(10),
            'current_period_ends_at' => now()->addDays(20),
        ]);

        $token = $this->loginAs($admin);

        $response = $this->withToken($token)->getJson("/api/v1/platform/groups/{$group->id}");
        $response->assertOk()
            ->assertJsonPath('data.id', $group->id)
            ->assertJsonPath('data.name', 'Test Group')
            ->assertJsonPath('data.current_subscription.status', 'active')
            ->assertJsonPath('data.current_subscription.mrr', '450000.0000')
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
    public function get_platform_group_detail_retourne_404_si_groupe_inexistant(): void
    {
        $admin = $this->creerSuperAdmin();
        $token = $this->loginAs($admin);

        $this->withToken($token)
            ->getJson('/api/v1/platform/groups/00000000-0000-0000-0000-000000000000')
            ->assertNotFound();
    }

    #[Test]
    public function get_platform_tenant_detail_retourne_metrics_et_subscription(): void
    {
        $admin = $this->creerSuperAdmin();
        $group = \App\Domain\Establishment\Models\Group::factory()->create(['country_code' => 'CM']);
        $est = \App\Domain\Establishment\Models\Establishment::factory()->create([
            'group_id' => $group->id,
            'name' => 'Hôtel Test',
            'currency' => 'XAF',
            'status' => 'active',
        ]);

        $token = $this->loginAs($admin);

        $response = $this->withToken($token)->getJson("/api/v1/platform/tenants/{$est->id}");
        $response->assertOk()
            ->assertJsonPath('data.id', $est->id)
            ->assertJsonPath('data.name', 'Hôtel Test')
            ->assertJsonPath('data.currency', 'XAF')
            ->assertJsonStructure([
                'data' => [
                    'id', 'name', 'currency', 'group_id', 'group_name',
                    'metrics' => ['rooms_total', 'rooms_occupied', 'occupancy_pct', 'active_users'],
                ],
            ]);
    }

    #[Test]
    public function get_platform_invoice_detail_retourne_group_et_plan(): void
    {
        $admin = $this->creerSuperAdmin();
        $group = \App\Domain\Establishment\Models\Group::factory()->create(['country_code' => 'CM']);
        $plan = \App\Domain\Subscription\Models\Plan::firstOrCreate(
            ['code' => 'starter'],
            [
                'name' => 'Starter',
                'status' => 'active',
                'billing_period' => 'monthly',
                'price' => '450000.00',
                'currency' => 'XAF',
                'overage_policy' => 'block',
                'trial_days' => 14,
                'is_public' => true,
                'sort_order' => 1,
            ],
        );
        $sub = \App\Domain\Subscription\Models\Subscription::create([
            'group_id' => $group->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'current_period_starts_at' => now()->subDays(15),
            'current_period_ends_at' => now()->addDays(15),
        ]);
        $inv = \App\Domain\Subscription\Models\SubscriptionInvoice::create([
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

        $token = $this->loginAs($admin);

        $response = $this->withToken($token)->getJson("/api/v1/platform/billing/invoices/{$inv->id}");
        $response->assertOk()
            ->assertJsonPath('data.id', $inv->id)
            ->assertJsonPath('data.number', 'INV-TEST-001')
            ->assertJsonPath('data.group_id', $group->id)
            ->assertJsonPath('data.plan_name', 'Starter')
            ->assertJsonPath('data.status', 'paid');
    }

    #[Test]
    public function get_platform_support_ticket_detail_retourne_conversation(): void
    {
        $admin = $this->creerSuperAdmin();
        $group = \App\Domain\Establishment\Models\Group::factory()->create();
        $user = \App\Domain\Identity\Models\User::factory()->create(['email' => 'client@test.local']);
        $ticket = \App\Domain\Support\Models\SupportTicket::create([
            'group_id' => $group->id,
            'created_by_user_id' => $user->id,
            'subject' => 'Test ticket',
            'category' => 'bug',
            'priority' => 'normal',
            'status' => 'open',
        ]);
        \App\Domain\Support\Models\SupportMessage::create([
            'ticket_id' => $ticket->id,
            'author_user_id' => $user->id,
            'author_kind' => 'customer',
            'body' => 'Mon message initial',
            'is_internal_note' => false,
        ]);

        $token = $this->loginAs($admin);

        $response = $this->withToken($token)->getJson("/api/v1/platform/support/tickets/{$ticket->id}");
        $response->assertOk()
            ->assertJsonPath('data.id', $ticket->id)
            ->assertJsonPath('data.subject', 'Test ticket')
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.messages.0.body', 'Mon message initial')
            ->assertJsonPath('data.messages.0.author_kind', 'customer');
    }

    #[Test]
    public function les_endpoints_de_detail_sont_403_pour_un_utilisateur_non_plateforme(): void
    {
        // Un user exploitation (établissement) ne doit pas pouvoir
        // consulter le détail plateforme — c'est l'invariant clé
        // de P5 (séparation structurelle des portails).
        $user = \App\Domain\Identity\Models\User::factory()->create([
            'email' => 'reception@test.local',
            'password' => 'Demo1234!',
            'is_platform_admin' => false,
        ]);
        $group = \App\Domain\Establishment\Models\Group::factory()->create();
        $token = $this->loginAs($user);

        // Les routes plateforme sont sous `auth:sanctum + platform.admin`.
        // Un user non-platform-admin reçoit 403, pas 401 (il est
        // authentifié, juste sans le rôle).
        $this->withToken($token)
            ->getJson('/api/v1/platform/groups/00000000-0000-0000-0000-000000000000')
            ->assertForbidden();
        $this->withToken($token)
            ->getJson('/api/v1/platform/tenants/00000000-0000-0000-0000-000000000000')
            ->assertForbidden();
    }

    private function creerSuperAdmin(): \App\Domain\Identity\Models\User
    {
        return \App\Domain\Identity\Models\User::factory()->create([
            'email' => 'admin@test.local',
            'password' => 'Demo1234!',
            'is_platform_admin' => true,
            'vendor_role' => 'super_admin',
        ]);
    }

    private function loginAs(\App\Domain\Identity\Models\User $user): string
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Demo1234!',
        ]);
        $response->assertOk();
        return $response->json('meta.token');
    }
}
