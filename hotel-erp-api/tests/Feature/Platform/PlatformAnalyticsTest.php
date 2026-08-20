<?php

declare(strict_types=1);

/**
 * Chantier 15 (lot 7) — analytique plateforme filtrable par période.
 *
 * Couvre :
 *   - GET /platform/kpis honore `period`/`from`/`to`, jamais figé
 *     à 30 jours.
 *   - Le revenu ne mélange jamais deux devises dans un même total
 *     (`revenue.by_currency`, une clé par devise).
 *   - La tendance mensuelle part des factures réellement émises.
 */

use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Subscription\Actions\GenerateInvoiceAction;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);
uses()->beforeEach(function () {
    $this->seed(RoleAndPermissionCatalogSeeder::class);
    \Illuminate\Support\Facades\DB::statement("SET app.bypass_rls = 'true'");
});

it('GET /platform/kpis sépare le revenu par devise, jamais un total mélangé', function (): void {
    $xafPlan = Plan::create([
        'code' => 'xaf-plan', 'name' => 'Plan XAF', 'status' => Plan::STATUS_ACTIVE,
        'billing_period' => Plan::PERIOD_MONTHLY, 'price' => 65_000, 'currency' => 'XAF',
        'included_notifications_per_period' => 0, 'included_storage_bytes' => 0,
        'included_users' => 1, 'included_establishments' => 1,
        'overage_policy' => Plan::OVERAGE_BLOCK, 'overage_unit_price' => 0,
        'features' => [], 'trial_days' => 0,
    ]);
    $eurPlan = Plan::create([
        'code' => 'eur-plan', 'name' => 'Plan EUR', 'status' => Plan::STATUS_ACTIVE,
        'billing_period' => Plan::PERIOD_MONTHLY, 'price' => 99, 'currency' => 'EUR',
        'included_notifications_per_period' => 0, 'included_storage_bytes' => 0,
        'included_users' => 1, 'included_establishments' => 1,
        'overage_policy' => Plan::OVERAGE_BLOCK, 'overage_unit_price' => 0,
        'features' => [], 'trial_days' => 0,
    ]);

    $now = Carbon::now();
    Subscription::withoutGroupScope()->create([
        'plan_id' => $xafPlan->id, 'group_id' => Group::factory()->create()->id,
        'status' => Subscription::STATUS_ACTIVE,
        'current_period_starts_at' => $now, 'current_period_ends_at' => $now->copy()->addMonth(),
    ]);
    Subscription::withoutGroupScope()->create([
        'plan_id' => $eurPlan->id, 'group_id' => Group::factory()->create()->id,
        'status' => Subscription::STATUS_ACTIVE,
        'current_period_starts_at' => $now, 'current_period_ends_at' => $now->copy()->addMonth(),
    ]);

    $superAdmin = User::factory()->create(['is_platform_admin' => true, 'vendor_role' => VendorRole::SUPER_ADMIN->value]);
    $role = Role::query()->where('slug', VendorRole::SUPER_ADMIN->value)->where('scope', 'platform')->firstOrFail();
    UserRole::create([
        'user_id' => $superAdmin->id, 'role_id' => $role->id,
        'group_id' => null, 'establishment_id' => null, 'granted_at' => now(),
    ]);
    Sanctum::actingAs($superAdmin, [], 'sanctum');

    $response = $this->getJson('/api/v1/platform/kpis?period=1y');

    $response->assertOk();
    $byCurrency = $response->json('data.revenue.by_currency');
    expect($byCurrency)->toHaveKey('XAF');
    expect($byCurrency)->toHaveKey('EUR');
    expect((float) $byCurrency['XAF']['mrr'])->toBe(65_000.0);
    expect((float) $byCurrency['EUR']['mrr'])->toBe(99.0);
});

it('GET /platform/kpis respecte la période demandée', function (): void {
    $plan = Plan::create([
        'code' => 'p1', 'name' => 'P1', 'status' => Plan::STATUS_ACTIVE,
        'billing_period' => Plan::PERIOD_MONTHLY, 'price' => 50_000, 'currency' => 'XAF',
        'included_notifications_per_period' => 0, 'included_storage_bytes' => 0,
        'included_users' => 1, 'included_establishments' => 1,
        'overage_policy' => Plan::OVERAGE_BLOCK, 'overage_unit_price' => 0,
        'features' => [], 'trial_days' => 0,
    ]);
    $group = Group::factory()->create();
    $subscription = Subscription::withoutGroupScope()->create([
        'plan_id' => $plan->id, 'group_id' => $group->id,
        'status' => Subscription::STATUS_ACTIVE,
        'current_period_starts_at' => now(), 'current_period_ends_at' => now()->addMonth(),
    ]);

    // Facture générée "aujourd'hui".
    app(GenerateInvoiceAction::class)->execute($subscription);

    $superAdmin = User::factory()->create(['is_platform_admin' => true, 'vendor_role' => VendorRole::SUPER_ADMIN->value]);
    $role = Role::query()->where('slug', VendorRole::SUPER_ADMIN->value)->where('scope', 'platform')->firstOrFail();
    UserRole::create([
        'user_id' => $superAdmin->id, 'role_id' => $role->id,
        'group_id' => null, 'establishment_id' => null, 'granted_at' => now(),
    ]);
    Sanctum::actingAs($superAdmin, [], 'sanctum');

    // Une période explicite dans le passé ne doit pas voir la
    // facture émise aujourd'hui.
    $past = $this->getJson('/api/v1/platform/kpis?from=2020-01-01&to=2020-01-31');
    $past->assertOk();
    expect($past->json('data.revenue.by_currency.XAF.invoiced_in_period') ?? 0.0)->toBe(0.0);

    // La période "ytd" (par défaut) la voit.
    $ytd = $this->getJson('/api/v1/platform/kpis?period=ytd');
    $ytd->assertOk();
    expect((float) $ytd->json('data.revenue.by_currency.XAF.invoiced_in_period'))->toBeGreaterThan(0.0);
});
