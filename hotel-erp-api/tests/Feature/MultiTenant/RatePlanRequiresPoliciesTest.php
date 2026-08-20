<?php

declare(strict_types=1);

use App\Domain\Rate\Actions\PublishRatePlanAction;
use App\Domain\Rate\Exceptions\RatePlanMissingPoliciesException;
use App\Domain\Rate\Models\RatePlan;

use function Pest\Laravel\actingAs;

/**
 * Chantier 16 — Outillage M1 (P1 étape 6 : annulation + garantie
 * obligatoires pour publier un tarif). Référence ADR-0044 §3.2.
 */

it('refuses to publish a rate plan without a cancellation policy', function (): void {
    $user = actingAs('admin');

    $action = app(PublishRatePlanAction::class);

    $plan = new RatePlan([
        'establishment_id' => 'est-1',
        'code' => 'BAR',
        'name' => 'Best Available Rate',
        'type' => 'BAR',
        'base_rate' => 25000,
        'currency' => 'XAF',
        'valid_from' => '2026-01-01',
        'is_active' => true,
        'is_published' => false,
        'cancellation_policy_id' => null,
        'guarantee_policy_id' => 'gp-1',
    ]);
    $plan->id = 'plan-1';

    expect(fn () => $action->execute($plan, $user->id))
        ->toThrow(RatePlanMissingPoliciesException::class);
});

it('refuses to publish a rate plan without a guarantee policy', function (): void {
    $user = actingAs('admin');

    $action = app(PublishRatePlanAction::class);

    $plan = new RatePlan([
        'establishment_id' => 'est-1',
        'code' => 'BAR',
        'name' => 'Best Available Rate',
        'type' => 'BAR',
        'base_rate' => 25000,
        'currency' => 'XAF',
        'valid_from' => '2026-01-01',
        'is_active' => true,
        'is_published' => false,
        'cancellation_policy_id' => 'cp-1',
        'guarantee_policy_id' => null,
    ]);
    $plan->id = 'plan-1';

    expect(fn () => $action->execute($plan, $user->id))
        ->toThrow(RatePlanMissingPoliciesException::class);
});

it('publishes a rate plan when both policies are set', function (): void {
    $user = actingAs('admin');

    $plan = new RatePlan([
        'establishment_id' => 'est-1',
        'code' => 'BAR',
        'name' => 'Best Available Rate',
        'type' => 'BAR',
        'base_rate' => 25000,
        'currency' => 'XAF',
        'valid_from' => '2026-01-01',
        'is_active' => true,
        'is_published' => false,
        'cancellation_policy_id' => 'cp-1',
        'guarantee_policy_id' => 'gp-1',
    ]);
    $plan->id = 'plan-1';

    $action = app(PublishRatePlanAction::class);
    $published = $action->execute($plan, $user->id);

    expect($published->is_published)->toBeTrue();
});
