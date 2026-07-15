<?php

declare(strict_types=1);

namespace App\Domain\Integration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A credential (API key, OAuth token, merchant id, …) attached to
 * a third-party integration. Stored encrypted at rest using
 * Laravel's Crypt facade — only the application can decrypt.
 *
 * Vol.1 §Module 5 Règle de gestion:
 *   "Aucune donnée client ne doit être transmise à un service tiers
 *    sans base légale ou consentement approprié."
 *
 * @property string $id
 * @property string $integration_id
 * @property string $establishment_id
 * @property string $key_name
 * @property string $encrypted_value
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property \Illuminate\Support\Carbon|null $last_rotated_at
 */
class IntegrationApiCredential extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'integration_api_credentials';

    protected $fillable = [
        'integration_id',
        'establishment_id',
        'key_name',
        'encrypted_value',
        'expires_at',
        'last_rotated_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'last_rotated_at' => 'datetime',
    ];

    protected $hidden = ['encrypted_value'];

    public function integration(): BelongsTo
    {
        return $this->belongsTo(Integration::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function setValueAttribute(string $value): void
    {
        $this->attributes['encrypted_value'] = \Illuminate\Support\Facades\Crypt::encryptString($value);
    }

    public function getValueAttribute(): string
    {
        return \Illuminate\Support\Facades\Crypt::decryptString($this->attributes['encrypted_value']);
    }
}
