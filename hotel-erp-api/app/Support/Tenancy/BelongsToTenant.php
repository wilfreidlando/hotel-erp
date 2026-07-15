<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use RuntimeException;

/**
 * Adds automatic multi-tenant isolation to an Eloquent model.
 *
 * Every query is scoped to the current `establishment_id` from the
 * TenancyContext. The matching PostgreSQL Row-Level Security policy
 * is enforced at the database layer — the trait is the application
 * layer of the same isolation rule.
 *
 * Migrations must `ENABLE ROW LEVEL SECURITY` on the table and
 * define the `tenant_isolation` policy. See database/migrations/.
 *
 * @template TModel of Model
 *
 * @mixin Model
 */
trait BelongsToTenant
{
    /**
     * Boot the trait.
     *
     * Adds a global scope that filters every query by the current
     * establishment_id. Disables the scope automatically when
     * tenancy is globally disabled (e.g. in console commands that
     * intentionally cross tenants, or when running as the
     * `platform.admin` user).
     */
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function (Model $model): void {
            if (self::tenancyDisabled()) {
                return;
            }

            $context = self::tenancyContext();

            if (! $model->getAttribute('establishment_id') && $context->currentEstablishmentId() !== null) {
                $model->setAttribute('establishment_id', $context->currentEstablishmentId());
            }
        });
    }

    /**
     * Resolve the tenancy context service. Overridable for tests.
     */
    protected static function tenancyContext(): TenancyContext
    {
        return App::make(TenancyContext::class);
    }

    /**
     * Check if tenancy is currently disabled (admin operations).
     */
    protected static function tenancyDisabled(): bool
    {
        return App::bound('tenancy.disabled') && App::make('tenancy.disabled') === true;
    }

    /**
     * Relationship: the establishment that owns this record.
     */
    public function establishment()
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Establishment::class);
    }

    /**
     * Get the current tenant ID without a model instance.
     */
    public static function currentTenantId(): ?string
    {
        return self::tenancyContext()->currentEstablishmentId();
    }

    /**
     * Start a query for this model that bypasses the tenant global scope.
     *
     * Static convenience proxy for the cases where a tenant-scoped
     * model needs to be queried outside the current establishment
     * context — e.g. cross-tenant lookups, platform-admin operations,
     * upserts keyed by a foreign establishment_id.
     *
     * Example:
     *   Integration::withoutTenancy()->updateOrCreate(...)
     *
     * The chainable form on a query builder
     * (`Integration::query()->withoutTenancy()`) is provided by
     * {@see \App\Providers\DomainServiceProvider::boot()} via a
     * `Builder::macro`. Both forms are equivalent; this static method
     * is the preferred form for tenant-scoped models.
     *
     * @return Builder<static>
     */
    public static function withoutTenancy(): Builder
    {
        // We use `withoutGlobalScope` directly (not the macro) so the
        // trait is self-contained and does not depend on a service
        // provider having booted before the first query runs.
        return static::query()->withoutGlobalScope(TenantScope::class);
    }
}
