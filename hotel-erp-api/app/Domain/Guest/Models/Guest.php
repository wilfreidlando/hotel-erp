<?php

declare(strict_types=1);

namespace App\Domain\Guest\Models;

use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 24 — Guest (Customer Data Platform).
 *
 * The single source of truth for a person across every establishment
 * (CDP pattern). Each establishment maintains its own behavioural
 * profile (`GuestEstablishmentProfile`).
 *
 * Blacklist (M24-É2):
 *   Per-establishment blacklist via `GuestBlacklist` model. An entry
 *   in `guest_blacklists` triggers a hard stop on every subsequent
 *   reservation/check-in (enforced by BookingPolicy). See
 *   Vol.1 §Module 24 — Parcours 4.
 *
 * GDPR:
 *   PII fields are encrypted at rest (`id_document_encrypted`,
 *   `bank_details_encrypted`). The `encrypted` cast uses Laravel's
 *   Crypt facade (AES-256-CBC) with the APP_KEY as the key — see
 *   config/app.php for the cipher. Right-to-be-forgotten =
 *   `softDelete()` + a scheduled anonymisation cron that scrubs PII
 *   but keeps the stay aggregate for accounting (Sprint D3).
 */
class Guest extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const VIP_SILVER = 'SILVER';
    public const VIP_GOLD = 'GOLD';
    public const VIP_PLATINUM = 'PLATINUM';

    public const BLACKLIST_ACTIVE = 'ACTIVE';
    public const BLACKLIST_LIFTED = 'LIFTED';

    protected $table = 'guests';

    protected $fillable = [
        'establishment_id', 'external_id', 'first_name', 'last_name',
        'email', 'phone', 'nationality', 'language', 'birth_date',
        'vip_status',
        'id_document_encrypted', 'id_document_last4',
        'bank_details_encrypted', 'marketing_consent',
        'data_processing_consent', 'consent_updated_at',
    ];

    protected $hidden = ['id_document_encrypted', 'bank_details_encrypted'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'consent_updated_at' => 'datetime',
            'marketing_consent' => 'boolean',
            'data_processing_consent' => 'boolean',
            'id_document_encrypted' => 'encrypted',
            'bank_details_encrypted' => 'encrypted',
        ];
    }

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function emails(): HasMany
    {
        return $this->hasMany(GuestEmail::class);
    }

    public function phones(): HasMany
    {
        return $this->hasMany(GuestPhone::class);
    }

    public function preferences(): HasMany
    {
        return $this->hasMany(GuestPreference::class);
    }

    public function establishmentProfiles(): HasMany
    {
        return $this->hasMany(GuestEstablishmentProfile::class);
    }

    public function blacklists(): HasMany
    {
        return $this->hasMany(GuestBlacklist::class);
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Establishment::class, 'establishment_id');
    }

    public function isBlacklisted(): bool
    {
        return $this->blacklists()->whereNull('lifted_at')->exists();
    }

    public function isVip(): bool
    {
        return $this->vip_status !== null;
    }

    public function fullName(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }
}
