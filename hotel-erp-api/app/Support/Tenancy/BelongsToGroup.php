<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Support\Tenancy\Contracts\GroupContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;

/**
 * Adds automatic group-scope isolation to an Eloquent model.
 *
 * Every query is filtered by the current `group_id` from the
 * GroupContext. The matching PostgreSQL Row-Level Security policy is
 * enforced at the database layer — the trait is the application
 * layer of the same isolation rule.
 *
 * Used by models that belong to a Group rather than an Establishment
 * (Brand, GroupRole, etc.). Models that belong to *both* a Group and
 * an Establishment should compose this trait with BelongsToTenant
 * and use the appropriate read model for cross-scope aggregation.
 *
 * The boot contract mirrors {@see BelongsToTenant} for symmetry:
 * - Adds a global GroupScope at boot.
 * - Auto-fills `group_id` on `creating` from the context.
 * - Provides `withoutGroupScope()` as the static convenience for
 *   legitimate cross-group reads (consolidation, audit, support).
 *
 * ADR-0033 — §2.3.
 *
 * @template TModel of Model
 *
 * @mixin Model
 */
trait BelongsToGroup
{
    public static function bootBelongsToGroup(): void
    {
        static::addGlobalScope(new GroupScope());

        static::creating(function (Model $model): void {
            if (self::groupScopeDisabled()) {
                return;
            }

            $context = self::groupContext();

            if (! $model->getAttribute('group_id') && $context->currentGroupId() !== null) {
                $model->setAttribute('group_id', $context->currentGroupId());
            }
        });
    }

    /**
     * Resolve the group context service. Overridable for tests.
     */
    protected static function groupContext(): GroupContext
    {
        return App::make(GroupContext::class);
    }

    /**
     * Check if group scope is currently disabled (group consolidation,
     * platform audit, support under SupportGrant).
     */
    protected static function groupScopeDisabled(): bool
    {
        return App::bound('group.scope.disabled') && App::make('group.scope.disabled') === true;
    }

    /**
     * Relationship: the group that owns this record.
     */
    public function group()
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Group::class);
    }

    /**
     * Get the current group ID without a model instance.
     */
    public static function currentGroupId(): ?string
    {
        return self::groupContext()->currentGroupId();
    }

    /**
     * Start a query for this model that bypasses the group global scope.
     *
     * Static convenience proxy for the cases where a group-scoped
     * model needs to be queried outside the current group context —
     * cross-group consolidations, platform-admin operations.
     *
     * Example:
     *   Brand::withoutGroupScope()->get()
     *
     * @return Builder<static>
     */
    public static function withoutGroupScope(): Builder
    {
        return static::query()->withoutGlobalScope(GroupScope::class);
    }
}
