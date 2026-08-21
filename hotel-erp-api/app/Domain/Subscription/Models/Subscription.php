<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Support\Tenancy\BelongsToGroup;

/**
 * Per-group SaaS subscription (SA-É1, D-007, SA-2 : « La souscription
 * est rattachée au groupe, jamais à un établissement »).
 *
 * Vol.1 §Module 7:
 *   "Gestion de l'abonnement par groupe/établissement : forfait
 *    souscrit, date de début, cycle de renouvellement, statut
 *    (essai, actif, suspendu, résilié)"
 *
 * Vol.1 Règle de gestion:
 *   "Un changement de forfait à la hausse s'applique immédiatement
 *    avec proratisation ; un changement à la baisse ne s'applique
 *    qu'à la prochaine échéance de facturation."
 *
 * Implementation:
 *   - `plan_id` is the currently active plan.
 *   - `pending_plan_id` holds a scheduled downgrade that takes
 *     effect at `current_period_ends_at`.
 *   - The status transitions are: trialing → active → suspended → cancelled.
 *   - On `suspend()`, the user keeps the data but loses write
 *     access (enforced by EnsureSubscriptionActive middleware).
 *
 * @property string $id
 * @property string $plan_id
 * @property string $group_id
 * @property string $status                          trialing | active | suspended | cancelled
 * @property \Illuminate\Support\Carbon|null $trial_ends_at
 * @property \Illuminate\Support\Carbon|null $current_period_starts_at
 * @property \Illuminate\Support\Carbon|null $current_period_ends_at
 * @property \Illuminate\Support\Carbon|null $suspended_at
 * @property string|null $suspension_reason
 * @property \Illuminate\Support\Carbon|null $cancelled_at
 * @property string|null $pending_plan_id
 * @property \Illuminate\Support\Carbon|null $pending_change_at
 * @property array<string,mixed>|null $metadata
 */
class Subscription extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;
    use BelongsToGroup;

    protected $table = 'subscriptions';

    public const STATUS_TRIALING = 'trialing';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_PAST_DUE = 'past_due';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'plan_id',
        'group_id',
        'status',
        'trial_ends_at',
        'current_period_starts_at',
        'current_period_ends_at',
        'suspended_at',
        'suspension_reason',
        'cancelled_at',
        'pending_plan_id',
        'pending_change_at',
        'metadata',
    ];

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'current_period_starts_at' => 'datetime',
        'current_period_ends_at' => 'datetime',
        'suspended_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'pending_change_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    // `group()` est fournie par BelongsToGroup — inutile de la redéfinir.
    // Il n'existe plus de relation `establishment()` directe : depuis
    // SA-É1, une souscription porte sur TOUS les établissements du
    // groupe, pas un seul. L'écran qui affichait le nom d'un
    // établissement par souscription (audit du 11 août) doit afficher
    // le nom du GROUPE désormais.

    public function pendingPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'pending_plan_id');
    }

    public function quotaUsages(): HasMany
    {
        return $this->hasMany(SubscriptionQuotaUsage::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SubscriptionInvoice::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isTrialing(): bool
    {
        return $this->status === self::STATUS_TRIALING;
    }

    public function isSuspended(): bool
    {
        return $this->status === self::STATUS_SUSPENDED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Read-only grace state: the subscription is suspended but
     * the data is still accessible (Vol.1 Règle de gestion).
     */
    public function isInGracePeriod(): bool
    {
        return $this->isSuspended();
    }

    /**
     * Vol.1 Règle de gestion: an active subscription allows
     * normal read AND write; a trialing one behaves the same; a
     * suspended one is read-only; a cancelled one is fully
     * blocked.
     */
    public function canRead(): bool
    {
        return in_array($this->status, [
            self::STATUS_TRIALING,
            self::STATUS_ACTIVE,
            self::STATUS_SUSPENDED, // grace
        ], true);
    }

    public function canWrite(): bool
    {
        return in_array($this->status, [
            self::STATUS_TRIALING,
            self::STATUS_ACTIVE,
        ], true);
    }
}
