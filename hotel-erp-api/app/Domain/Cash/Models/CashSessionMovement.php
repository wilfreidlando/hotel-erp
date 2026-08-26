<?php

declare(strict_types=1);

namespace App\Domain\Cash\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cash session movement (in/out) — closes M31-5.
 *
 * Movements tracked:
 *   - `OPENING_FLOAT` — initial float (mirror of `cash_sessions.opening_float`)
 *   - `TOPUP`          — cash added during the session (e.g. bank withdrawal)
 *   - `WITHDRAWAL`     — cash taken during the session (e.g. to safe)
 *   - `SAFE_DROP`      — cash moved to the in-room safe
 *   - `SAFE_PICKUP`    — cash taken from the safe
 *   - `ADJUSTMENT`     — manual correction (validated)
 *
 * Each movement carries `direction` (`IN` or `OUT`) and updates the
 * session's running balance when added to `closing_theoretical`.
 */
class CashSessionMovement extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    public const DIRECTION_IN = 'IN';
    public const DIRECTION_OUT = 'OUT';

    public const KIND_OPENING_FLOAT = 'OPENING_FLOAT';
    public const KIND_TOPUP = 'TOPUP';
    public const KIND_WITHDRAWAL = 'WITHDRAWAL';
    public const KIND_SAFE_DROP = 'SAFE_DROP';
    public const KIND_SAFE_PICKUP = 'SAFE_PICKUP';
    public const KIND_ADJUSTMENT = 'ADJUSTMENT';

    protected $table = 'cash_session_movements';

    protected $fillable = [
        'establishment_id', 'cash_session_id', 'direction', 'kind',
        'currency', 'amount', 'reason',
        'declared_by_user_id', 'approved_by_user_id',
        'declared_at', 'approved_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'declared_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CashSession::class, 'cash_session_id');
    }
}
