<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Audit\AuditTrailObserver;
use App\Support\Tenancy\Contracts\TenancyContext;
use App\Support\Tenancy\RequestTenancyContext;
use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

/**
 * Wires up the cross-cutting concerns that every domain relies on:
 *
 *   - The TenancyContext service (singleton, lives for the request)
 *   - The AuditTrailObserver (registered against the audited models)
 *   - Strict mode + preventLazyLoading for safer Eloquent behavior
 *   - URL forced scheme in environments behind a reverse proxy
 *
 * Domain-specific providers (e.g. EventServiceProvider, RouteServiceProvider)
 * are registered per-context in their own files.
 */
class DomainServiceProvider extends ServiceProvider
{
    /**
     * Models whose create/update/delete events are written to the
     * audit log. Add new models here whenever a new model picks up
     * the `ObservesAuditable` trait — otherwise the observer will
     * silently skip it (the trait is a no-op marker; only models
     * listed here are actually wired to the AuditTrailObserver).
     *
     * List is the exhaustive result of grepping
     * the Models directory tree for `use ObservesAuditable;`
     * on 2026-07-14. Sorted alphabetically by FQCN for stable diffs.
     */
    private const AUDITED_MODELS = [
        \App\Domain\Configuration\Models\Currency::class,
        \App\Domain\Configuration\Models\DocumentTemplate::class,
        \App\Domain\Configuration\Models\EmailTemplate::class,
        \App\Domain\Configuration\Models\RatePeriod::class,
        \App\Domain\Configuration\Models\RoleThreshold::class,
        \App\Domain\Configuration\Models\SmsTemplate::class,
        \App\Domain\Configuration\Models\Tax::class,
        \App\Domain\Configuration\Models\WorkflowDefinition::class,
        \App\Domain\Configuration\Models\WorkflowStep::class,
        \App\Domain\Configuration\Models\WorkflowTransition::class,
        \App\Domain\Establishment\Models\Establishment::class,
        \App\Domain\Establishment\Models\Terminal::class,
        \App\Domain\Identity\Models\Role::class,
        \App\Domain\Identity\Models\User::class,
        \App\Domain\Identity\Models\UserInvitation::class,
        \App\Domain\Identity\Models\UserRole::class,
        \App\Domain\Identity\Models\UserSession::class,
        \App\Domain\Integration\Models\Integration::class,
    ];

    public function register(): void
    {
        $this->app->singleton(TenancyContext::class, RequestTenancyContext::class);
    }

    public function boot(): void
    {
        // Eloquent guards
        Model::shouldBeStrict(! app()->isProduction());
        Model::preventLazyLoading(! app()->isProduction());
        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());

        // Audit observer
        $observer = app(AuditTrailObserver::class);
        foreach (self::AUDITED_MODELS as $modelClass) {
            $modelClass::observe($observer);
        }

        // `Builder::withoutTenancy()` — removes the TenantScope global
        // scope for the rest of the query chain. Used by:
        //   - Cross-tenant lookups (e.g. middleware checking a target
        //     establishment's subscription before the tenancy context
        //     has been resolved).
        //   - Platform-admin operations (e.g. Integration upsert keyed
        //     by a foreign establishment_id that the current request
        //     may not be scoped to).
        //   - Validation guards that must look up entities from a
        //     *parent* tenant context (Group lookups, plan lookups).
        // The `hasGlobalMacro` guard makes the registration idempotent —
        // the provider may boot more than once in Octane / test contexts
        // and a duplicate `Builder::macro()` call throws a fatal error.
        // Note: Eloquent distinguishes `hasMacro` (instance, local
        // macros on a specific builder) from `hasGlobalMacro` (static,
        // registered via `Builder::macro()`). We registered a global
        // macro, so we check the global registry.
        if (! Builder::hasGlobalMacro('withoutTenancy')) {
            Builder::macro('withoutTenancy', function (): Builder {
                /** @var Builder $this */
                return $this->withoutGlobalScope(TenantScope::class);
            });
        }

        // Trust the X-Forwarded-Proto header when behind a reverse proxy
        if (app()->environment('staging', 'production')) {
            URL::forceScheme('https');
        }
    }
}
