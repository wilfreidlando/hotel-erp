<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Global Eloquent scope that filters all queries by the current
 * establishment_id. Mirrors the PostgreSQL Row-Level Security policy.
 *
 * @implements Scope<Model>
 */
final class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (app()->bound('tenancy.disabled') && app()->make('tenancy.disabled') === true) {
            return;
        }

        $context = app(\App\Support\Tenancy\Contracts\TenancyContext::class);
        $establishmentId = $context->currentEstablishmentId();

        if ($establishmentId === null) {
            // No tenant in context — refuse to leak data. The RLS policy
            // at the DB layer is the backstop, but we fail fast here.
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->getTable() . '.establishment_id', $establishmentId);
    }
}
