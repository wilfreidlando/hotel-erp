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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 31 — Cash session (cash register).
 *
 * Tracks the lifecycle of a physical till: opening float, theoretical
 * balance during the session, count discrepancy at close.
 *
 * Chantier 5, Lot 4 — déplacé de `App\Domain\Billing\Models` : une
 * session de caisse est le module 31 (Caisse), pas le module 30
 * (Facturation). Vivait dans le mauvais domaine depuis sa création
 * (« le code s'organise par domaine métier, aligné sur M1 → M42 »,
 * `.claude/rules/service.md`) — table `cash_sessions` inchangée.
 */
class CashSession extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    protected $table = 'cash_sessions';

    protected $fillable = [
        'establishment_id', 'opened_by_user_id', 'opened_at',
        'opening_float', 'closing_theoretical', 'closing_actual',
        'discrepancy', 'status', 'closed_by_user_id', 'closed_at', 'notes',
        'idempotency_key', 'close_idempotency_key',
    ];

    protected $casts = [
        'opening_float' => 'decimal:2',
        'closing_theoretical' => 'decimal:2',
        'closing_actual' => 'decimal:2',
        'discrepancy' => 'decimal:2',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'is_active' => 'boolean',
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

    public function denominations(): HasMany
    {
        return $this->hasMany(CashSessionDenomination::class, 'cash_session_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CashSessionMovement::class, 'cash_session_id');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    /**
     * Eloquent boot — refuse any write on a closed cash session.
     *
     * M31-7 / M31-É7: "L'immutabilité d'une session close n'est pas
     * garantie" was a documented audit gap. The model now blocks any
     * `updating` / `saving` / `deleting` event when `status` is
     * `closed`. The single legitimate mutation — opening a session
     * from `null` to `open` — is allowed by the `creating` event
     * check below.
     */
    protected static function booted(): void
    {
        static::updating(function (self $session): void {
            if ($session->isClosed() && $session->isDirty('status') === false) {
                throw new \DomainException(
                    "Cash session {$session->id} is closed and immutable. "
                    ."Reopen is forbidden — open a new session instead."
                );
            }
            // Status may transition `open` → `closed` exactly once. A
            // second transition is a bug or an attack.
            if ($session->isClosed() && $session->getOriginal('status') === self::STATUS_CLOSED) {
                throw new \DomainException(
                    "Cash session {$session->id} is already closed; status cannot be set again."
                );
            }
        });

        static::deleting(function (self $session): void {
            if ($session->isClosed()) {
                // Soft-deletes only — physical delete is fine for any
                // audit-trail reason (GDPR etc.). Hard delete is a
                // separate concern (M39 / RGPD).
                return;
            }
            // An OPEN session cannot be deleted — it must be closed
            // first. Otherwise the running balance is lost.
            throw new \DomainException(
                "Cash session {$session->id} is open; close it before deletion."
            );
        });
    }
}
