<?php

declare(strict_types=1);

namespace App\Domain\Pos\Models;

use App\Domain\Pos\Exceptions\InvalidLineTransitionException;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * POS — Sale line (one item on a sale).
 *
 * State machine:
 *   draft → sent_to_kitchen (kds) → in_preparation → ready → served
 *                              ↘ voided (with reason)
 *
 * @property string $id
 * @property string $sale_id
 * @property string|null $item_id
 * @property string $item_name
 * @property string|null $item_sku
 * @property string|null $station
 * @property string $quantity
 * @property string $unit_price
 * @property string $amount
 * @property string $tax_rate
 * @property string|null $tax_id
 * @property string $tax_amount
 * @property string $discount_amount
 * @property array|null $modifiers
 * @property string|null $notes
 * @property string $status
 * @property string|null $voided_reason
 * @property \Illuminate\Support\Carbon|null $sent_at
 * @property \Illuminate\Support\Carbon|null $prepared_at
 * @property \Illuminate\Support\Carbon|null $served_at
 * @property \Illuminate\Support\Carbon|null $voided_at
 */
class PosSaleLine extends Model
{
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SENT = 'sent_to_kitchen';
    public const STATUS_IN_PREP = 'in_preparation';
    public const STATUS_READY = 'ready';
    public const STATUS_SERVED = 'served';
    public const STATUS_VOIDED = 'voided';

    protected $table = 'pos_sale_lines';

    protected $fillable = [
        'sale_id', 'item_id', 'item_name', 'item_sku', 'station',
        'quantity', 'unit_price', 'amount', 'tax_rate', 'tax_id',
        'tax_amount', 'currency', 'discount_amount', 'modifiers', 'notes',
        'status', 'voided_reason', 'sent_at', 'prepared_at', 'served_at',
        'voided_at', 'voided_by_user_id', 'comped_by_user_id', 'comped_reason',
        'sort_order', 'cost_of_goods_sold',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'amount' => 'decimal:2',
        'tax_rate' => 'decimal:4',
        'tax_amount' => 'decimal:2',
        'currency' => 'string',
        'discount_amount' => 'decimal:2',
        'modifiers' => 'array',
        'sent_at' => 'datetime',
        'prepared_at' => 'datetime',
        'served_at' => 'datetime',
        'voided_at' => 'datetime',
        'sort_order' => 'integer',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(PosSale::class, 'sale_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(PosItem::class, 'item_id');
    }

    public function canTransitionTo(string $next): bool
    {
        return match ($this->status) {
            self::STATUS_DRAFT => in_array($next, [self::STATUS_SENT, self::STATUS_VOIDED], true),
            self::STATUS_SENT => in_array($next, [self::STATUS_IN_PREP, self::STATUS_READY, self::STATUS_VOIDED], true),
            self::STATUS_IN_PREP => in_array($next, [self::STATUS_READY, self::STATUS_VOIDED], true),
            self::STATUS_READY => in_array($next, [self::STATUS_SERVED, self::STATUS_VOIDED], true),
            self::STATUS_SERVED, self::STATUS_VOIDED => false,
            default => false,
        };
    }

    public function transitionTo(string $next, string $actorId, ?string $reason = null): void
    {
        // Chantier 5, Lot 4 — une remontée hors-ligne rejouée après
        // coupure peut retrouver la ligne déjà dans l'état visé (la
        // première tentative a réussi côté serveur, seule la réponse
        // s'est perdue). Ce n'est pas une transition invalide : c'est
        // le résultat attendu, traité comme un succès idempotent
        // plutôt qu'un second échec (ADR-0049).
        if ($this->status === $next) {
            return;
        }
        if (! $this->canTransitionTo($next)) {
            throw new InvalidLineTransitionException($this->status, $next);
        }

        $attrs = ['status' => $next];
        if ($next === self::STATUS_SENT) {
            $attrs['sent_at'] = now();
        }
        if ($next === self::STATUS_READY) {
            $attrs['prepared_at'] = now();
        }
        if ($next === self::STATUS_SERVED) {
            $attrs['served_at'] = now();
        }
        if ($next === self::STATUS_VOIDED) {
            $attrs['voided_at'] = now();
            $attrs['voided_by_user_id'] = $actorId;
            $attrs['voided_reason'] = $reason ?? 'unspecified';
        }
        $this->update($attrs);
    }
}

