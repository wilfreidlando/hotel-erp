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

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }
}
