<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Models;

use App\Domain\Purchasing\Enums\PurchaseOrderStatus;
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
 * Purchasing — Purchase order (Bon de Commande).
 *
 * Lifecycle: DRAFT → PENDING_APPROVAL → APPROVED → SENT →
 * PARTIALLY_RECEIVED | FULLY_RECEIVED → INVOICED → CLOSED.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $supplier_id
 * @property string|null $request_id
 * @property string $number
 * @property string|null $supplier_reference
 * @property PurchaseOrderStatus $status
 * @property \Illuminate\Support\Carbon $order_date
 * @property \Illuminate\Support\Carbon|null $expected_delivery_date
 * @property string $subtotal
 * @property string $tax_total
 * @property string $total
 * @property string $currency
 * @property int $payment_terms_days
 * @property array|null $delivery_address
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon|null $sent_at
 * @property string|null $created_by
 * @property string|null $approved_by
 * @property \Illuminate\Support\Carbon|null $approved_at
 * @property \Illuminate\Support\Carbon|null $closed_at
 */
class PurchaseOrder extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'purchase_orders';

    protected $fillable = [
        'establishment_id', 'supplier_id', 'request_id', 'number',
        'supplier_reference', 'status', 'order_date', 'expected_delivery_date',
        'subtotal', 'tax_total', 'total', 'currency', 'payment_terms_days',
        'delivery_address', 'notes', 'sent_at', 'created_by',
        'approved_by', 'approved_at', 'closed_at',
    ];

    protected $casts = [
        'status' => PurchaseOrderStatus::class,
        'order_date' => 'date',
        'expected_delivery_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'total' => 'decimal:2',
        'payment_terms_days' => 'integer',
        'delivery_address' => 'array',
        'sent_at' => 'datetime',
        'approved_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class, 'request_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class, 'po_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class, 'po_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SupplierInvoice::class, 'po_id');
    }

    public function isTerminal(): bool
    {
        return $this->status->isTerminal();
    }

    public function transitionTo(PurchaseOrderStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw new \App\Domain\Purchasing\Exceptions\PurchaseOrderImmutableException(
                $this->status->value,
                "transition to {$next->value}",
            );
        }
        $this->status = $next;
        $this->save();
    }

    public function recomputeTotals(): void
    {
        $subtotal = (float) $this->lines()->sum('line_total');
        $tax = (float) $this->lines()->sum(\DB::raw('line_total * tax_rate'));
        $this->update([
            'subtotal' => $subtotal,
            'tax_total' => round($tax, 2),
            'total' => round($subtotal + $tax, 2),
        ]);
    }
}
