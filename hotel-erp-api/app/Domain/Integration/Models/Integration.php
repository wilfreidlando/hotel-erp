<?php

declare(strict_types=1);

namespace App\Domain\Integration\Models;

use App\Domain\Integration\Events\IntegrationConnected;
use App\Domain\Integration\Events\IntegrationDeactivated;
use App\Domain\Integration\Events\IntegrationFailed;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Registry of an active integration instance for an establishment.
 *
 * One establishment may have at most one active instance of each
 * {@see IntegrationType}. UUID v7 primary key (ADR-0003).
 *
 * @property string $id
 * @property string $establishment_id
 * @property IntegrationType $type
 * @property IntegrationStatus $status
 * @property string $name
 * @property string|null $description
 * @property string|null $endpoint_url
 * @property array<string, mixed>|null $metadata
 * @property string|null $last_tested_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 *
 * @property-read IntegrationConfig|null $config
 * @property-read \Illuminate\Database\Eloquent\Collection<IntegrationIncident> $incidents
 */
class Integration extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'integrations';

    protected $fillable = [
        'type',
        'status',
        'name',
        'description',
        'endpoint_url',
        'metadata',
        'last_tested_at',
        'consent_basis',
        'consent_notes',
        'shares_client_data',
    ];

    protected $casts = [
        'type' => IntegrationType::class,
        'status' => IntegrationStatus::class,
        'metadata' => 'array',
        'last_tested_at' => 'datetime',
        'shares_client_data' => 'boolean',
    ];

    // ---- relationships ----

    public function config(): HasOne
    {
        return $this->hasOne(IntegrationConfig::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(IntegrationIncident::class)->orderByDesc('occurred_at');
    }

    /**
     * Encrypted credentials attached to this integration
     * (API keys, OAuth tokens, merchant ids).
     */
    public function credentials(): HasMany
    {
        return $this->hasMany(IntegrationApiCredential::class);
    }

    /**
     * Outbound webhook subscriptions.
     */
    public function webhooks(): HasMany
    {
        return $this->hasMany(IntegrationWebhook::class);
    }

    /**
     * Rolling health-check log.
     */
    public function healthChecks(): HasMany
    {
        return $this->hasMany(IntegrationHealthCheck::class)->orderByDesc('checked_at');
    }

    // ---- helpers ----

    /**
     * Mark the integration as active and record a successful test.
     */
    public function markActive(): void
    {
        $this->forceFill([
            'status' => IntegrationStatus::ACTIVE,
            'last_tested_at' => now(),
        ])->save();
    }

    /**
     * Mark the integration as failed after a connection test.
     */
    public function markFailed(): void
    {
        $this->forceFill([
            'status' => IntegrationStatus::FAILED,
            'last_tested_at' => now(),
        ])->save();
    }

    /**
     * Disable the integration.
     */
    public function disable(): void
    {
        $this->forceFill([
            'status' => IntegrationStatus::DISABLED,
        ])->save();
    }

    public function isUsable(): bool
    {
        return $this->status->isUsable();
    }

    public function hasConfig(): bool
    {
        return $this->config !== null;
    }
}
