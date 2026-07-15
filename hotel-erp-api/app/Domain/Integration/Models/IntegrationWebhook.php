<?php

declare(strict_types=1);

namespace App\Domain\Integration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Outbound webhook subscription. The platform POSTs domain events
 * (booking.created, payment.captured, check_in.completed, …)
 * to the configured `target_url`, signed with the `secret` in
 * the `X-Hotel-ERP-Signature` header.
 *
 * The subscription is auto-disabled after 10 consecutive failures
 * (Vol.1 Règle de gestion: "Un incident sur une intégration tierce
 * déclenche une alerte et un mode dégradé"). A disabled webhook
 * does NOT block platform operations — that's the whole point of
 * the WebhookDispatcherService's "fire and forget" loop.
 *
 * @property string $id
 * @property string $integration_id
 * @property string $establishment_id
 * @property string $event_pattern
 * @property string $target_url
 * @property string $secret                       HMAC key, never logged
 * @property bool   $is_active
 * @property int    $timeout_seconds
 * @property int    $consecutive_failures
 * @property \Illuminate\Support\Carbon|null $disabled_at
 * @property string|null $disabled_reason
 */
class IntegrationWebhook extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'integration_webhooks';

    protected $fillable = [
        'integration_id',
        'establishment_id',
        'event_pattern',
        'target_url',
        'secret',
        'is_active',
        'timeout_seconds',
        'consecutive_failures',
        'disabled_at',
        'disabled_reason',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'timeout_seconds' => 'integer',
        'consecutive_failures' => 'integer',
        'disabled_at' => 'datetime',
    ];

    protected $hidden = ['secret'];

    public const MAX_FAILURES_BEFORE_DISABLE = 10;

    public function integration(): BelongsTo
    {
        return $this->belongsTo(Integration::class);
    }

    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }

    /**
     * Vol.1 "déclenche une alerte et un mode dégradé":
     * disable the webhook if it has crossed the failure threshold.
     */
    public function recordFailure(string $reason): void
    {
        $this->consecutive_failures += 1;
        if ($this->consecutive_failures >= self::MAX_FAILURES_BEFORE_DISABLE
            && ! $this->isDisabled()) {
            $this->disabled_at = now();
            $this->disabled_reason = "Auto-disabled after {$this->consecutive_failures} consecutive failures: {$reason}";
            $this->is_active = false;
        }
        $this->save();
    }

    public function recordSuccess(): void
    {
        $this->consecutive_failures = 0;
        $this->save();
    }

    /**
     * Match a domain event name (e.g. "booking.created") against
     * the pattern (e.g. "booking.*").
     */
    public function matches(string $eventName): bool
    {
        $pattern = $this->event_pattern;
        if ($pattern === $eventName) {
            return true;
        }
        if (! str_contains($pattern, '*')) {
            return false;
        }
        $regex = '/^' . str_replace('\*', '.*', preg_quote($pattern, '/')) . '$/';
        return (bool) preg_match($regex, $eventName);
    }
}
