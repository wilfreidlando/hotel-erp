<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A commercial plan / offer in the SaaS catalog.
 *
 * Vol.1 §Module 7:
 *   "Catalogue des offres commerciales (ex : Starter, Pro,
 *    Enterprise) avec modules et fonctionnalités activés par offre."
 *
 * Plans are platform-level (NOT tenant-scoped) — they are managed
 * by the SaaS super admin. Subscriptions are per-establishment
 * (see {@see Subscription}).
 *
 * @property string $id
 * @property string $code                          stable identifier (starter, pro, enterprise…)
 * @property string $name
 * @property string|null $description
 * @property string $status                        active | archived
 * @property string $billing_period                monthly | yearly
 * @property string $price                         decimal as string (12,2)
 * @property string $currency                      ISO-4217
 * @property int    $included_notifications_per_period
 * @property int    $included_storage_bytes
 * @property int    $included_users
 * @property int    $included_establishments
 * @property string $overage_policy                block | charge
 * @property string $overage_unit_price            decimal as string (12,4)
 * @property array<string,bool>|null $features
 * @property int    $trial_days
 */
class Plan extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'plans';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    public const PERIOD_MONTHLY = 'monthly';
    public const PERIOD_YEARLY = 'yearly';

    public const OVERAGE_BLOCK = 'block';
    public const OVERAGE_CHARGE = 'charge';

    protected $fillable = [
        'code',
        'name',
        'description',
        'status',
        'billing_period',
        'price',
        'currency',
        'included_notifications_per_period',
        'included_storage_bytes',
        'included_users',
        'included_establishments',
        'overage_policy',
        'overage_unit_price',
        'features',
        'trial_days',
        // `is_public` (2026_07_18_000001) et `sort_order`
        // (2026_07_18_000002) existent en base depuis des migrations
        // ultérieures mais n'avaient jamais été ajoutées ici — trouvé
        // en constatant que la factory de test ne pouvait créer aucun
        // Plan (MassAssignmentException).
        'is_public',
        'sort_order',
    ];

    protected $casts = [
        'features' => 'array',
        'price' => 'decimal:2',
        'overage_unit_price' => 'decimal:4',
        'included_notifications_per_period' => 'integer',
        'included_storage_bytes' => 'integer',
        'included_users' => 'integer',
        'included_establishments' => 'integer',
        'trial_days' => 'integer',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function hasFeature(string $feature): bool
    {
        return (bool) ($this->features[$feature] ?? false);
    }
}
