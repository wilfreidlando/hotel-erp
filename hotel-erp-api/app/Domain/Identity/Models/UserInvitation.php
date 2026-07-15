<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * UserInvitation (Module 4 — onboarding flow).
 *
 * A platform admin / group admin / establishment admin invites a
 * new user to an establishment by email. The invitation carries
 * a signed token (hashed at rest) and an expiry. Accepting the
 * invitation creates the user (or attaches to an existing one)
 * and writes a `user_roles` row.
 *
 * Lifecycle: pending → accepted | revoked | expired
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $role_id
 * @property string $email
 * @property string|null $name
 * @property string $token_hash
 * @property string|null $invited_by
 * @property \Illuminate\Support\Carbon $expires_at
 * @property \Illuminate\Support\Carbon|null $accepted_at
 * @property string|null $accepted_by_user_id
 * @property \Illuminate\Support\Carbon|null $revoked_at
 * @property string|null $revoked_by
 * @property string|null $revoked_reason
 * @property string $locale
 * @property array<string, mixed>|null $metadata
 */
class UserInvitation extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'user_invitations';

    protected $fillable = [
        'establishment_id',
        'role_id',
        'email',
        'name',
        'token_hash',
        'invited_by',
        'expires_at',
        'accepted_at',
        'accepted_by_user_id',
        'revoked_at',
        'revoked_by',
        'revoked_reason',
        'locale',
        'metadata',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
        'revoked_at' => 'datetime',
        'metadata' => 'array',
    ];

    public const DEFAULT_TTL_HOURS = 72;

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class, 'establishment_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function acceptedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by_user_id');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    /**
     * Has the invitation been accepted?
     */
    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    /**
     * Has the invitation been explicitly revoked?
     */
    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    /**
     * Has the invitation expired (now > expires_at) without being
     * accepted or revoked?
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->isPast()
            && ! $this->isAccepted()
            && ! $this->isRevoked();
    }

    /**
     * Is the invitation still usable (pending and not expired)?
     */
    public function isPending(): bool
    {
        return ! $this->isAccepted()
            && ! $this->isRevoked()
            && ! $this->isExpired();
    }

    /**
     * Build the default expiry (now + TTL).
     */
    public static function defaultExpiry(int $ttlHours = self::DEFAULT_TTL_HOURS): Carbon
    {
        return Carbon::now()->addHours($ttlHours);
    }
}
