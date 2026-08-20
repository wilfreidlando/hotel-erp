<?php

declare(strict_types=1);

/**
 * Chantier 19 (M7-É11) — endpoints d'administration d'abonnement
 * protégés par `platform.admin`.
 *
 * Les cinq routes — `POST subscription/`, `POST subscription/change-plan`,
 * `POST subscription/suspend`, `POST subscription/reactivate`,
 * `POST subscription/cancel` — refusent (403) tout appelant qui n'est
 * pas Super Admin. Avant la correction du 20 août 2026, elles vivaient
 * sous `auth:sanctum` seul : un utilisateur authentifié — y compris un
 * compte d'exploitation d'un établissement — pouvait désigner un
 * `subscription_id` dans le corps et exécuter la mutation. La garde
 * `EnsurePlatformAdmin` (`app/Http/Middleware/EnsurePlatformAdmin.php`)
 * est posée au niveau routeur (cf. `routes/api.php:319`).
 *
 * La preuve couvre les cinq routes, un test par route, avec un
 * acteur `is_platform_admin = false` (utilisateur d'exploitation
 * rattaché à un établissement). Chaque test vérifie :
 *   - 403 sur l'appel HTTP,
 *   - l'absence d'effet de bord sur l'état métier (la garde 403 est
 *     levée AVANT l'invocation de l'Action sous-jacente).
 *
 * Source : docs/01-metier/modules/M07-abonnements-saas.md (M7-É11),
 * docs/05-execution/plan.md § Chantier 19.
 */

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function makePlan(): Plan
{
    return Plan::create([
        'code' => 'starter-ch19',
        'name' => 'Starter (Chantier 19)',
        'status' => Plan::STATUS_ACTIVE,
        'billing_period' => Plan::PERIOD_MONTHLY,
        'price' => 65_000,
        'currency' => 'XAF',
        'included_notifications_per_period' => 100,
        'included_storage_bytes' => 1024,
        'included_users' => 5,
        'included_establishments' => 1,
        'overage_policy' => Plan::OVERAGE_BLOCK,
        'overage_unit_price' => 0,
        'features' => [],
        'trial_days' => 0,
    ]);
}

function makeSubscriptionFor(?Group $group = null): Subscription
{
    $plan = makePlan();
    $group ??= Group::factory()->create();
    $now = Carbon::now();

    return Subscription::withoutGroupScope()->create([
        'plan_id' => $plan->id,
        'group_id' => $group->id,
        'status' => Subscription::STATUS_ACTIVE,
        'current_period_starts_at' => $now,
        'current_period_ends_at' => $now->copy()->addMonth(),
    ]);
}

/**
 * Utilisateur d'exploitation — `is_platform_admin = false`,
 * aucun rôle plateforme. C'est la cible privilégiée du trou M7-É11 :
 * un réceptionniste authentifié pouvait suspendre ou résilier
 * n'importe quelle souscription de la plateforme.
 */
function actingAsExploitationUser(): User
{
    $est = Establishment::factory()->create();
    $user = User::factory()->create([
        'email' => 'reception@etablissement.test',
        'is_platform_admin' => false,
        'vendor_role' => null,
    ]);
    DB::table('user_establishment')->insert([
        'user_id' => $user->id,
        'establishment_id' => $est->id,
        'role' => 'director',
        'active' => true,
        'joined_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    Sanctum::actingAs($user, [], 'sanctum');

    return $user;
}

it('M7-É11 — POST /api/v1/subscription est interdit à un utilisateur d\'exploitation', function (): void {
    actingAsExploitationUser();
    $group = Group::factory()->create();
    $plan = makePlan();

    $this->postJson('/api/v1/subscription', [
        'group_id' => $group->id,
        'plan_id' => $plan->id,
    ])->assertStatus(403);

    // Aucune souscription n'a été créée par l'appel (la garde 403
    // est levée AVANT que la mutation n'atteigne la base).
    expect(Subscription::withoutGroupScope()->count())->toBe(0);
});

it('M7-É11 — POST /api/v1/subscription/change-plan est interdit à un utilisateur d\'exploitation', function (): void {
    actingAsExploitationUser();
    $subscription = makeSubscriptionFor();

    $this->postJson('/api/v1/subscription/change-plan', [
        'subscription_id' => $subscription->id,
        'plan_id' => $subscription->plan_id,
    ])->assertStatus(403);

    // L'état de la souscription est inchangé (la garde 403 est
    // levée AVANT l'invocation de ChangePlanAction).
    expect($subscription->fresh()->plan_id)->toBe($subscription->plan_id);
});

it('M7-É11 — POST /api/v1/subscription/suspend est interdit à un utilisateur d\'exploitation', function (): void {
    actingAsExploitationUser();
    $subscription = makeSubscriptionFor();

    $this->postJson('/api/v1/subscription/suspend', [
        'subscription_id' => $subscription->id,
        'reason' => 'impayé test',
    ])->assertStatus(403);

    expect($subscription->fresh()->status)->toBe(Subscription::STATUS_ACTIVE);
});

it('M7-É11 — POST /api/v1/subscription/reactivate est interdit à un utilisateur d\'exploitation', function (): void {
    actingAsExploitationUser();
    $subscription = makeSubscriptionFor();
    // On la bascule en suspended pour vérifier que l'appel n'a pas
    // d'effet de bord (l'utilisateur ne doit pas pouvoir non plus
    // forcer la réactivation depuis suspended).
    $subscription->update(['status' => Subscription::STATUS_SUSPENDED]);

    $this->postJson('/api/v1/subscription/reactivate', [
        'subscription_id' => $subscription->id,
    ])->assertStatus(403);

    expect($subscription->fresh()->status)->toBe(Subscription::STATUS_SUSPENDED);
});

it('M7-É11 — POST /api/v1/subscription/cancel est interdit à un utilisateur d\'exploitation', function (): void {
    actingAsExploitationUser();
    $subscription = makeSubscriptionFor();

    $this->postJson('/api/v1/subscription/cancel', [
        'subscription_id' => $subscription->id,
        'reason' => 'annulation sauvage',
    ])->assertStatus(403);

    expect($subscription->fresh()->status)->toBe(Subscription::STATUS_ACTIVE);
});
