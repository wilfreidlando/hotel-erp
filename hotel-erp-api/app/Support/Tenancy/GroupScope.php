<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Global Eloquent scope that filters all queries by the current
 * `group_id` from the GroupContext.
 *
 * Symmetric counterpart to {@see TenantScope} for models that belong
 * to a Group rather than (or in addition to) an Establishment —
 * e.g. Brand, GroupRole, GroupMember.
 *
 * Behaviour mirrors TenantScope:
 * - When `group.scope.disabled` is bound to true (cross-group
 *   administrative operations, group consolidation reads), the scope
 *   is bypassed.
 * - When the context has no group ID, the scope refuses to leak data
 *   by appending `1 = 0` to the query — same fail-fast contract as
 *   TenantScope. The RLS policy at the DB layer is the backstop.
 *
 * ADR-0033 — §2.4.
 *
 * @implements Scope<Model>
 */
final class GroupScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (app()->bound('group.scope.disabled') && app()->make('group.scope.disabled') === true) {
            return;
        }

        $context = app(\App\Support\Tenancy\Contracts\GroupContext::class);
        $groupId = $context->currentGroupId();

        if ($groupId === null) {
            // No group in context — refuse to leak data.
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->getTable() . '.group_id', $groupId);
    }
}
