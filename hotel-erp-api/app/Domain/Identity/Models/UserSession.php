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

/**
 * UserSession (Module 4 — active session tracking).
 *
 * One row per successful login. `token_id` references the Sanctum
 * `personal_access_tokens.id` (nullable, in case the session was
 * created from a magic-link / webhook / console flow).
 *
 * Last activity is bumped by middleware on every authenticated
 * request. The `prune:user-sessions` console command deletes rows
 * older than the configured TTL.
 *
 * @property string $id
 * @property string $user_id
 * @property int|null $token_id
 * @property string|null $establishment_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $device_name
 * @property string|null $platform
 * @property string|null $browser
 * @property bool $is_current
 * @property \Illuminate\Support\Carbon $last_activity_at
 * @property \Illuminate\Support\Carbon $login_at
 * @property \Illuminate\Support\Carbon|null $revoked_at
 * @property string|null $revoked_reason
 * @property string|null $revoked_by
 * @property array<string, mixed>|null $metadata
 */
class UserSession extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'user_sessions';

    protected $fillable = [
        'user_id',
        'token_id',
        'establishment_id',
        'ip_address',
        'user_agent',
        'device_name',
        'platform',
        'browser',
        'is_current',
        'last_activity_at',
        'login_at',
        'revoked_at',
        'revoked_reason',
        'revoked_by',
        'metadata',
    ];

    protected $casts = [
        'is_current' => 'boolean',
        'last_activity_at' => 'datetime',
        'login_at' => 'datetime',
        'revoked_at' => 'datetime',
        'token_id' => 'integer',
        'metadata' => 'array',
    ];

    public const DEFAULT_TTL_DAYS = 30;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class, 'establishment_id');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isActive(): bool
    {
        return ! $this->isRevoked();
    }
}
