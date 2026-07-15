<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One-time, short-lived challenge token issued at step 1 of the
 * MFA login flow (LoginAction returns it when the user has
 * `mfa_enabled = true`). The client must present it back to
 * MfaLoginChallengeAction along with a valid TOTP code.
 *
 * We persist the SHA-256 hash of the token (never the plaintext)
 * and consume it on first use. The plaintext is only ever
 * returned to the caller at issue time.
 *
 * @property string $id
 * @property string $user_id
 * @property string|null $establishment_id
 * @property string $token_hash
 * @property \Illuminate\Support\Carbon $expires_at
 * @property \Illuminate\Support\Carbon|null $consumed_at
 * @property \Illuminate\Support\Carbon $created_at
 */
class MfaChallengeToken extends Model
{
    use HasUuids;

    protected $table = 'mfa_challenge_tokens';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'establishment_id',
        'token_hash',
        'expires_at',
        'consumed_at',
        'created_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'consumed_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
