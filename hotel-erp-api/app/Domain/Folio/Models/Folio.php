<?php

declare(strict_types=1);

namespace App\Domain\Folio\Models;

use App\Domain\Folio\Enums\FolioStatus;
use App\Domain\Guest\Models\Guest;
use App\Domain\Reservation\Models\Reservation;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * HOTFIX-CHECKLIST.md#c1 — the Folio is the operational aggregate of
 * a guest's stay. It accumulates every charge and every payment, then
 * closes to a final invoice at check-out.
 *
 * Invariants:
 *  - `balance_cents` is the running sum of (charges − payments).
 *    Always zero before the folio can be closed.
 *  - `status` transitions: OPEN → (CLOSED | CANCELLED). Once terminal,
 *    no further writes are accepted.
 *  - One folio per reservation (enforced by the unique constraint on
 *    (establishment_id, reservation_id)).
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $reservation_id
 * @property string $guest_id
 * @property FolioStatus $status
 * @property string $currency
 * @property int $balance_cents
 */
class Folio extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'folios';

    protected $fillable = [
        'establishment_id', 'reservation_id', 'guest_id',
        'folio_type', 'city_ledger_account_id',
        'status', 'currency', 'balance_cents',
        'opened_at', 'opened_by_user_id',
        'closed_at', 'closed_by_user_id',
        'lamport_seq', 'created_offline', 'terminal_id', 'synced_at',
        'idempotency_key',
    ];

    protected $casts = [
        'status' => FolioStatus::class,
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'synced_at' => 'datetime',
        'balance_cents' => 'integer',
        'lamport_seq' => 'integer',
        'created_offline' => 'boolean',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    // ─── Relations ────────────────────────────────────────────────────

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Identity\Models\User::class, 'opened_by_user_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Identity\Models\User::class, 'closed_by_user_id');
    }

    public function charges(): HasMany
    {
        return $this->hasMany(FolioCharge::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FolioPayment::class);
    }

    // ─── Domain methods ──────────────────────────────────────────────

    public function isOpen(): bool
    {
        return $this->status === FolioStatus::OPEN;
    }

    public function isBalanced(): bool
    {
        return $this->balance_cents === 0;
    }

    /**
     * Chantier 3 (23 août 2026) — le nombre de décimales est une
     * propriété de la devise (M8-É2/M30-14), jamais la constante `2`.
     */
    public function formattedBalance(): string
    {
        $decimals = \App\Domain\Configuration\Models\Currency::resolveFor($this->establishment_id, $this->currency)->decimal_places;

        return number_format($this->balance_cents / 100, $decimals, '.', ' ') . ' ' . $this->currency;
    }

    /**
     * Add a charge to the folio balance. Caller is expected to be
     * inside a DB::transaction.
     */
    public function applyCharge(int $cents): void
    {
        $this->balance_cents += $cents;
        $this->save();
    }

    /**
     * Record a payment against the folio. Reduces the balance.
     */
    public function applyPayment(int $cents): void
    {
        $this->balance_cents -= $cents;
        $this->save();
    }
}