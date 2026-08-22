<?php

declare(strict_types=1);

namespace App\Domain\Billing\Models;

use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 30 — Invoice line (snapshot of the billable item at issue time).
 *
 * Snapshots the price + tax at the moment the invoice is issued.
 * Editing a line after issue creates a credit note (avoir), never a
 * silent mutation.
 *
 * @property string $id
 * @property string $invoice_id
 * @property string|null $source
 * @property string|null $source_id
 * @property string $description
 * @property string $quantity
 * @property string $unit_price
 * @property string $amount
 * @property string $tax_rate
 * @property string $tax_amount
 * @property array|null $tax_breakdown
 */
class InvoiceLine extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'invoice_lines';

    protected $fillable = [
        'invoice_id', 'source', 'source_id', 'description',
        'quantity', 'unit_price', 'amount', 'tax_rate', 'tax_amount',
        'tax_breakdown', 'service_date', 'sort_order',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'amount' => 'decimal:2',
        'tax_rate' => 'decimal:4',
        'tax_amount' => 'decimal:2',
        'tax_breakdown' => 'array',
        'service_date' => 'date',
        'sort_order' => 'integer',
    ];

    /**
     * Chantier 4 — M30-8/M30-É5 : le docblock de cette classe promettait
     * déjà l'immutabilité post-émission, sans aucune garde réelle.
     * Une ligne d'une facture non-`draft` ne peut plus être modifiée
     * ni supprimée — seule une nouvelle facture (avoir) corrige.
     */
    protected static function booted(): void
    {
        $guard = function (self $line): void {
            $invoice = $line->invoice()->withoutTrashed()->first();
            if ($invoice === null || $invoice->status === Invoice::STATUS_DRAFT) {
                return;
            }

            throw new \App\Domain\Billing\Exceptions\InvoiceImmutableException($invoice->id, $invoice->status);
        };

        static::updating($guard);
        static::deleting($guard);
    }

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }
}
