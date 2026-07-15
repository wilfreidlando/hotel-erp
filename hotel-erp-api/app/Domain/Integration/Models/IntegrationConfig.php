<?php

declare(strict_types=1);

namespace App\Domain\Integration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores encrypted credentials and options for one integration instance.
 *
 * Credentials are stored encrypted at rest using Laravel's built-in
 * encryption (AES-256-CBC). The `credentials` column is cast to an
 * encrypted JSON array; it is NEVER returned in plain text by API
 * resources.
 *
 * @property string $id
 * @property string $integration_id
 * @property string $establishment_id
 * @property array<string, mixed> $credentials   encrypted JSON
 * @property array<string, mixed>|null $options  non-sensitive config
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class IntegrationConfig extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'integration_configs';

    protected $fillable = [
        'integration_id',
        'credentials',
        'options',
    ];

    protected $casts = [
        // Laravel's encrypted cast: encrypt on write, decrypt on read.
        // The DB stores the ciphertext; the app sees the plaintext.
        'credentials' => 'encrypted:array',
        'options' => 'array',
    ];

    // ---- relationships ----

    public function integration(): BelongsTo
    {
        return $this->belongsTo(Integration::class);
    }

    // ---- helpers ----

    /**
     * Return a masked version of the credentials for API responses.
     *
     * Never expose raw secrets. Each connector decides which fields
     * can be shown (e.g. the last 4 digits of a card, or the key
     * fingerprint). By default we return no field values at all.
     *
     * @return array<string, mixed>
     */
    public function maskedCredentials(): array
    {
        return array_fill_keys(array_keys($this->credentials ?? []), '********');
    }
}
