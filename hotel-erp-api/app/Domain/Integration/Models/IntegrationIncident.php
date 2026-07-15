<?php

declare(strict_types=1);

namespace App\Domain\Integration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only journal of integration incidents (sync failures, API errors, timeouts).
 *
 * Partitioned monthly to keep write performance on high-volume tenants
 * (same strategy as audit_logs). Rows are never updated or deleted.
 *
 * @property string $id
 * @property string $integration_id
 * @property string $establishment_id
 * @property IncidentSeverity $severity
 * @property string $event_type            descriptive slug, e.g. connection_timeout, sync_failed
 * @property string $message                human-readable summary
 * @property int|null $http_code
 * @property string|null $provider_code    external error code if available
 * @property array<string, mixed>|null $context   extra debug info (request id, trace…)
 * @property \Illuminate\Support\Carbon $occurred_at
 * @property \Illuminate\Support\Carbon|null $resolved_at
 * @property \Illuminate\Support\Carbon $created_at
 */
class IntegrationIncident extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'integration_incidents';

    public const UPDATED_AT = null; // append-only

    protected $fillable = [
        'integration_id',
        'severity',
        'event_type',
        'message',
        'http_code',
        'provider_code',
        'context',
        'occurred_at',
        'resolved_at',
    ];

    protected $casts = [
        'severity' => IncidentSeverity::class,
        'http_code' => 'integer',
        'context' => 'array',
        'occurred_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    // ---- relationships ----

    public function integration(): BelongsTo
    {
        return $this->belongsTo(Integration::class);
    }

    // ---- helpers ----

    /**
     * Mark this incident as resolved.
     */
    public function resolve(): void
    {
        $this->forceFill(['resolved_at' => now()])->save();
    }

    public function isResolved(): bool
    {
        return $this->resolved_at !== null;
    }
}
