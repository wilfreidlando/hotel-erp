<?php

declare(strict_types=1);

namespace Tests\Unit\Tenancy;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Integration\Models\Integration;
use App\Domain\Subscription\Models\Subscription;
use App\Support\Tenancy\BelongsToTenant;
use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Tests\TestCase;

/**
 * @group tenancy
 *
 * P0-B regression test.
 *
 * The P0-B bug was a `BadMethodCallException: Call to undefined
 * method App\Domain\Integration\Models\Integration::withoutTenancy()`,
 * which crashed every authenticated route on the platform. The fix
 * adds:
 *   - A `Builder::withoutTenancy()` macro (registered once in
 *     `DomainServiceProvider::boot()`) for the chainable form
 *     `Model::query()->withoutTenancy()`.
 *   - A static `BelongsToTenant::withoutTenancy()` method for the
 *     direct form `TenantModel::withoutTenancy()`.
 *
 * These tests assert both forms are wired, the macro is idempotent,
 * and non-tenant models (Group, Subscription) also get the chainable
 * form — even though they carry no TenantScope today, they may in
 * the future, and a missing macro would fail-open into data leaks.
 */
describe('withoutTenancy() (P0-B fix)', function (): void {
    describe('Builder macro', function (): void {
        it('is registered on Illuminate\\Database\\Eloquent\\Builder', function (): void {
            // Laravel 12 distinguishes `hasMacro` (instance) from
            // `hasGlobalMacro` (static). `Builder::macro()` registers
            // globally, so we use the global check.
            expect(Builder::hasGlobalMacro('withoutTenancy'))->toBeTrue();
        });

        it('is idempotent — re-booting the provider does not throw', function (): void {
            // Re-invoke boot() on a fresh provider instance, twice, to
            // simulate Octane / test-suite re-boot. The hasGlobalMacro
            // guard must absorb the second registration silently.
            $provider = new \App\Providers\DomainServiceProvider(app());
            $provider->boot();
            $provider->boot();

            expect(Builder::hasGlobalMacro('withoutTenancy'))->toBeTrue();
        });

        it('removes the TenantScope from the query', function (): void {
            $builder = Integration::query()->withoutTenancy();

            // The removed scope is no longer in the applied scopes list.
            $reflection = new \ReflectionClass($builder);
            $scopesProperty = $reflection->getProperty('scopes');
            $scopesProperty->setAccessible(true);
            $scopes = $scopesProperty->getValue($builder);

            expect($scopes)->not->toHaveKey(TenantScope::class);
        });

        it('is available on non-tenant models (Group, Subscription)', function (): void {
            // Both call sites in the codebase (CreateEstablishmentInput,
            // EnsureEstablishmentActive) rely on this form for models
            // that do not use the BelongsToTenant trait. The macro must
            // therefore be defined on the global Builder, not scoped to
            // a particular model.
            expect(Group::query()->withoutTenancy())->toBeInstanceOf(Builder::class)
                ->and(Subscription::query()->withoutTenancy())->toBeInstanceOf(Builder::class);
        });
    });

    describe('Static method on BelongsToTenant models', function (): void {
        it('is defined on Integration (regression for the P0-B crash)', function (): void {
            expect(method_exists(Integration::class, 'withoutTenancy'))->toBeTrue();
        });

        it('is defined on Establishment', function (): void {
            expect(method_exists(Establishment::class, 'withoutTenancy'))->toBeTrue();
        });

        it('returns a Builder instance', function (): void {
            $builder = Integration::withoutTenancy();

            expect($builder)->toBeInstanceOf(Builder::class);
        });

        it('removes the TenantScope from the returned builder', function (): void {
            $builder = Integration::withoutTenancy();

            $reflection = new \ReflectionClass($builder);
            $scopesProperty = $reflection->getProperty('scopes');
            $scopesProperty->setAccessible(true);
            $scopes = $scopesProperty->getValue($builder);

            expect($scopes)->not->toHaveKey(TenantScope::class);
        });

        it('returns a builder bound to the calling model (static::query)', function (): void {
            $builder = Integration::withoutTenancy();
            expect($builder->getModel())->toBeInstanceOf(Integration::class);

            $builder = Establishment::withoutTenancy();
            expect($builder->getModel())->toBeInstanceOf(Establishment::class);
        });
    });

    describe('Trait contract', function (): void {
        it('is required by all tenant-scoped models (spot-check)', function (): void {
            // Anchors the contract: a model that does not use the trait
            // must NOT silently get the static method via inheritance.
            $integrationUses = class_uses_recursive(Integration::class);
            $establishmentUses = class_uses_recursive(Establishment::class);

            expect($integrationUses)->toContain(BelongsToTenant::class)
                ->and($establishmentUses)->toContain(BelongsToTenant::class);
        });
    });
});
