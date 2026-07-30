<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Models;

use App\Domain\Purchasing\Enums\SupplierInvoiceStatus;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Purchasing — Supplier invoice (facture fournisseur).
 *
 * Must clear 3-way match (PO + Receipt + Invoice) before being
 * approved and ready for payment.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $supplier_id
 * @property string|null $po_id
 * @property string $invoice_number
 * @property \Illuminate\Support\Carbon $invoice_date
 * @property \Illuminate\Support\Carbon $due_date
 * @property string $subtotal
 * @property string $tax_total
 * @property string $total
 * @property string $currency
 * @property SupplierInvoiceStatus $status
 * @property \Illuminate\Support\Carbon|null $matched_at
 * @property string|null $matched_by
 * @property array|null $match_variances
 * @property string|null $approved_by
 * @property \Illuminate\Support\Carbon|null $approved_at
 * @property string|null $paid_by
 * @property \Illuminate\Support\Carbon|null $paid_at
 * @property string|null $dispute_reason
 * @property string|null $document_id
 */
class SupplierInvoice extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'supplier_invoices';

    protected $fillable = [
        'establishment_id', 'supplier_id', 'po_id', 'invoice_number',
        'invoice_date', 'due_date', 'subtotal', 'tax_total', 'total',
        'currency', 'status', 'matched_at', 'matched_by', 'match_variances',
        'approved_by', 'approved_at', 'paid_by', 'paid_at',
        'dispute_reason', 'document_id',
    ];

    protected $casts = [
        'status' => SupplierInvoiceStatus::class,
        'invoice_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'total' => 'decimal:2',
        'matched_at' => 'datetime',
        'match_variances' => 'array',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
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

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function transitionTo(SupplierInvoiceStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw new \RuntimeException(sprintf(
                'Cannot transition supplier invoice from %s to %s.',
                $this->status->value,
                $next->value,
            ));
        }
        $this->status = $next;
        $this->save();
    }
}
