<?php

declare(strict_types=1);

/**
 * Chantier 15 (lot 6) — facturation SaaS, cycle complet.
 *
 * Couvre les invariants qui motivent ce lot :
 *   - Numérotation séquentielle, sans trou ni doublon (corrige
 *     l'ancien suffixe aléatoire non garanti unique).
 *   - Idempotence : rejouer la génération pour la même période d'un
 *     même abonnement ne crée jamais une seconde facture.
 *   - XAF (sans sous-unité) : le total est arrondi au multiple de 25,
 *     avec une ligne d'arrondi explicite quand elle est non nulle.
 *   - Immutabilité : un avoir corrige une facture émise, qui devient
 *     alors non modifiable — jamais de suppression ni de second avoir.
 *   - L'API de gestion (génération manuelle, statut, avoir) exige
 *     `platform.subscription.invoice.manage`, pas seulement l'accès
 *     plateforme générique.
 */

use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Subscription\Actions\GenerateInvoiceAction;
use App\Domain\Subscription\Actions\IssueSubscriptionInvoiceCreditNoteAction;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Subscription\Models\SubscriptionInvoice;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);
uses()->beforeEach(function () {
    $this->seed(RoleAndPermissionCatalogSeeder::class);
    \Illuminate\Support\Facades\DB::statement("SET app.bypass_rls = 'true'");
});

function makeXafPlan(): Plan
{
    return Plan::create([
        'code' => 'starter-test',
        'name' => 'Starter (test)',
        'status' => Plan::STATUS_ACTIVE,
        'billing_period' => Plan::PERIOD_MONTHLY,
        'price' => 65_010, // volontairement pas déjà multiple de 25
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

function makeSubscription(Plan $plan, ?Group $group = null): Subscription
{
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

function actingAsSuperAdmin(): User
{
    $superAdmin = User::factory()->create([
        'is_platform_admin' => true,
        'vendor_role' => VendorRole::SUPER_ADMIN->value,
    ]);
    $role = Role::query()->where('slug', VendorRole::SUPER_ADMIN->value)->where('scope', 'platform')->firstOrFail();
    UserRole::create([
        'user_id' => $superAdmin->id,
        'role_id' => $role->id,
        'group_id' => null,
        'establishment_id' => null,
        'granted_at' => now(),
    ]);
    Sanctum::actingAs($superAdmin, [], 'sanctum');

    return $superAdmin;
}

it('génère une numérotation séquentielle, sans trou ni doublon', function (): void {
    $plan = makeXafPlan();
    $sub1 = makeSubscription($plan);
    $sub2 = makeSubscription($plan);

    $action = app(GenerateInvoiceAction::class);
    $invoice1 = $action->execute($sub1);
    $invoice2 = $action->execute($sub2);

    expect($invoice1->number)->not->toBe($invoice2->number);

    // Format INV-{année}-{numéro croissant, zéro-paddé}.
    preg_match('/^INV-\d{4}-(\d{6})$/', $invoice1->number, $m1);
    preg_match('/^INV-\d{4}-(\d{6})$/', $invoice2->number, $m2);
    expect($m1)->not->toBeEmpty();
    expect($m2)->not->toBeEmpty();
    expect((int) $m2[1])->toBe((int) $m1[1] + 1);
});

it('est idempotente : rejouer la génération pour la même période ne crée pas de doublon', function (): void {
    $plan = makeXafPlan();
    $subscription = makeSubscription($plan);
    $action = app(GenerateInvoiceAction::class);

    $first = $action->execute($subscription);
    $second = $action->execute($subscription);

    expect($second->id)->toBe($first->id);
    expect(SubscriptionInvoice::where('subscription_id', $subscription->id)->count())->toBe(1);
});

it('arrondit le total XAF au multiple de 25, avec une ligne d\'arrondi explicite', function (): void {
    $plan = makeXafPlan(); // prix 65 010 XAF
    $subscription = makeSubscription($plan);

    $invoice = app(GenerateInvoiceAction::class)->execute($subscription);

    expect((float) $invoice->total % 25)->toBe(0.0);
    $roundingLine = collect($invoice->line_items)->firstWhere('label', 'Arrondi (XAF, multiple de 25)');
    expect($roundingLine)->not->toBeNull();
});

it('un avoir corrige une facture émise, qui devient immuable — pas de second avoir', function (): void {
    $plan = makeXafPlan();
    $subscription = makeSubscription($plan);
    $invoice = app(GenerateInvoiceAction::class)->execute($subscription);

    $action = app(IssueSubscriptionInvoiceCreditNoteAction::class);
    $creditNote = $action->execute($invoice, 'Erreur de plan facturé', null);

    expect($creditNote->amount)->toEqual($invoice->fresh()->total);
    expect($invoice->fresh()->status)->toBe(SubscriptionInvoice::STATUS_VOID);

    expect(fn () => $action->execute($invoice->fresh(), 'Deuxième tentative', null))
        ->toThrow(ValidationException::class);
});

it('POST /platform/billing/subscriptions/{id}/generate-invoice exige platform.subscription.invoice.manage', function (): void {
    $plan = makeXafPlan();
    $subscription = makeSubscription($plan);

    // Commercial éditeur : accès plateforme générique, mais pas
    // cette permission de gestion de la facturation.
    $commercial = User::factory()->create([
        'is_platform_admin' => true,
        'vendor_role' => VendorRole::COMMERCIAL_EDITOR->value,
    ]);
    $role = Role::query()->where('slug', VendorRole::COMMERCIAL_EDITOR->value)->where('scope', 'platform')->firstOrFail();
    UserRole::create([
        'user_id' => $commercial->id, 'role_id' => $role->id,
        'group_id' => null, 'establishment_id' => null, 'granted_at' => now(),
    ]);
    Sanctum::actingAs($commercial, [], 'sanctum');

    $this->postJson("/api/v1/platform/billing/subscriptions/{$subscription->id}/generate-invoice")
        ->assertStatus(403);

    expect(SubscriptionInvoice::where('subscription_id', $subscription->id)->count())->toBe(0);
});

it('POST /platform/billing/subscriptions/{id}/generate-invoice fonctionne pour le Super administrateur', function (): void {
    $plan = makeXafPlan();
    $subscription = makeSubscription($plan);
    actingAsSuperAdmin();

    $response = $this->postJson("/api/v1/platform/billing/subscriptions/{$subscription->id}/generate-invoice");

    $response->assertStatus(201);
    expect(SubscriptionInvoice::where('subscription_id', $subscription->id)->count())->toBe(1);
});
