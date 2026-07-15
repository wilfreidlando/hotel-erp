<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-period quota usage for a single metric (notifications, storage).
 *
 * Vol.1 §Module 7:
 *   "Les quotas de notifications et de stockage sont réinitialisés
 *    au début de chaque période de facturation."
 *
 * One row per (subscription, metric, period_start). New rows are
 * created at period boundary; the previous row is preserved for
 * history.
 *
 * @property string $id
 * @property string $subscription_id
 * @property string $metric                          notifications_email, notifications_sms, storage_bytes, ...
 * @property \Illuminate\Support\Carbon $period_start
 * @property \Illuminate\Support\Carbon $period_end
 * @property int $used
 * @property int $included
 * @property int $overage                            used - included (clamped at 0)
 * @property \Illuminate\Support\Carbon|null $last_recorded_at
 */
class SubscriptionQuotaUsage extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'subscription_quota_usages';

    public const METRIC_NOTIFICATIONS_EMAIL = 'notifications_email';
    public const METRIC_NOTIFICATIONS_SMS = 'notifications_sms';
    public const METRIC_NOTIFICATIONS_WHATSAPP = 'notifications_whatsapp';
    public const METRIC_STORAGE_BYTES = 'storage_bytes';

    protected $fillable = [
        'subscription_id',
        'metric',
        'period_start',
        'period_end',
        'used',
        'included',
        'overage',
        'last_recorded_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'used' => 'integer',
        'included' => 'integer',
        'overage' => 'integer',
        'last_recorded_at' => 'datetime',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function isExceeded(): bool
    {
        return $this->used > $this->included;
    }
}
