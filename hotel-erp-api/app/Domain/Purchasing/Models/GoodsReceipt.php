<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Models;

use App\Domain\Purchasing\Enums\GoodsReceiptStatus;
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
 * Purchasing — Goods receipt (bons de réception).
 *
 * Validating a receipt writes PURCHASE_RECEIPT movements into the
 * inventory (cf. CreateGoodsReceiptAction).
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $po_id
 * @property string $receipt_number
 * @property GoodsReceiptStatus $status
 * @property string|null $received_by
 * @property \Illuminate\Support\Carbon $received_at
 * @property string|null $delivery_note_ref
 * @property string $subtotal
 * @property string $tax_total
 * @property string $total
 * @property string|null $notes
 * @property string|null $validated_by
 * @property \Illuminate\Support\Carbon|null $validated_at
 */
class GoodsReceipt extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'goods_receipts';

    protected $fillable = [
        'establishment_id', 'po_id', 'receipt_number', 'status',
        'received_by', 'received_at', 'delivery_note_ref',
        'subtotal', 'tax_total', 'total', 'notes',
        'validated_by', 'validated_at',
    ];

    protected $casts = [
        'status' => GoodsReceiptStatus::class,
        'received_at' => 'datetime',
        'validated_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(GoodsReceiptLine::class, 'receipt_id');
    }

    public function transitionTo(GoodsReceiptStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw new \RuntimeException(sprintf(
                'Cannot transition goods receipt from %s to %s.',
                $this->status->value,
                $next->value,
            ));
        }
        $this->status = $next;
        $this->save();
    }

    public function recomputeTotals(): void
    {
        $subtotal = (float) $this->lines()->where('accepted', true)->sum('line_total');
        $this->update([
            'subtotal' => $subtotal,
            'total' => $subtotal, // tax assumed included in po line_total for V1
        ]);
    }
}
