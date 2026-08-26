<?php

declare(strict_types=1);

namespace App\Domain\Billing\Models;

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
 * Module 30 — Invoice (legal document).
 *
 * Lifecycle: draft → issued → partially_paid | paid → overdue → cancelled | credited.
 * A credited invoice is fully compensated by the linked CreditNote.
 *
 * @property string $id
 * @property string $number
 * @property string $establishment_id
 * @property string $customer_id
 * @property string $customer_kind
 * @property string $customer_name
 * @property string|null $customer_address
 * @property string|null $customer_tax_id
 * @property string|null $folio_id
 * @property string|null $reservation_id
 * @property string $scope
 * @property string $currency
 * @property string $subtotal
 * @property string $tax_total
 * @property string $total
 * @property string $paid_amount
 * @property string $balance
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $issued_at
 * @property \Illuminate\Support\Carbon|null $paid_at
 * @property \Illuminate\Support\Carbon|null $due_at
 * @property string|null $city_ledger_account_id
 * @property string|null $refunds_invoice_id
 * @property string|null $notes
 */
class Invoice extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ISSUED = 'issued';
    public const STATUS_PAID = 'paid';
    public const STATUS_PARTIALLY_PAID = 'partially_paid';
    public const STATUS_OVERDUE = 'overdue';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_CREDITED = 'credited';

    public const SCOPE_GLOBAL = 'GLOBAL';
    public const SCOPE_ACCOMMODATION = 'ACCOMMODATION';
    public const SCOPE_F_B = 'F_B';
    public const SCOPE_EXTRAS = 'EXTRAS';

    public const CUSTOMER_GUEST = 'GUEST';
    public const CUSTOMER_COMPANY = 'COMPANY';

    protected $table = 'invoices';

    protected $fillable = [
        'number', 'establishment_id', 'customer_id', 'customer_kind',
        'customer_name', 'customer_address', 'customer_tax_id',
        'folio_id', 'reservation_id', 'scope', 'currency',
        'subtotal', 'tax_total', 'total', 'rounding_adjustment', 'paid_amount', 'balance',
        'status', 'issued_at', 'paid_at', 'due_at',
        'city_ledger_account_id', 'refunds_invoice_id', 'notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'total' => 'decimal:2',
        'rounding_adjustment' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance' => 'decimal:2',
        'issued_at' => 'datetime',
        'paid_at' => 'datetime',
        'due_at' => 'datetime',
    ];

    /**
     * Champs de contenu financier — jamais modifiables une fois la
     * facture sortie de `draft` (M30-8/M30-É5). `status`, `paid_amount`,
     * `balance`, `paid_at`, `notes` restent volontairement mutables :
     * le suivi des règlements évolue légitimement après émission,
     * seul le **contenu** de la facture (montants, devise, numéro,
     * rattachements) est figé.
     *
     * @var list<string>
     */
    private const array IMMUTABLE_AFTER_ISSUANCE = [
        'number', 'establishment_id', 'customer_id', 'customer_kind',
        'customer_name', 'customer_address', 'customer_tax_id',
        'folio_id', 'reservation_id', 'scope', 'currency',
        'subtotal', 'tax_total', 'total', 'rounding_adjustment',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $invoice): void {
            if (! $invoice->exists) {
                return;
            }

            $originalStatus = $invoice->getOriginal('status');
            if ($originalStatus === self::STATUS_DRAFT || $originalStatus === null) {
                return;
            }

            $dirtyImmutableFields = array_intersect(
                array_keys($invoice->getDirty()),
                self::IMMUTABLE_AFTER_ISSUANCE,
            );
            if ($dirtyImmutableFields !== []) {
                throw new \App\Domain\Billing\Exceptions\InvoiceImmutableException(
                    $invoice->id,
                    (string) $originalStatus,
                );
            }
        });
    }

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

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class, 'invoice_id')->orderBy('sort_order');
    }

    public function taxes(): HasMany
    {
        return $this->hasMany(InvoiceTax::class, 'invoice_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'invoice_id');
    }

    /** ADR-0063 — créances issues d'un rattachement compte débiteur en souffrance. */
    public function receivables(): HasMany
    {
        return $this->hasMany(Receivable::class, 'invoice_id');
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class, 'invoice_id');
    }

    public function isFullyPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    /** Recompute totals from lines + taxes. */
    /**
     * Chantier 3 — M30-14/M30-15 : `$subtotal`/`$tax` sont des sommes
     * exactes (aucun arrondi intermédiaire — les lignes et taxes sont
     * déjà correctes chacune pour elle-même). Seul le total à payer
     * est arrondi, au multiple propre à la devise (`Currency`), avec
     * l'écart matérialisé par `rounding_adjustment` — jamais absorbé
     * silencieusement dans le total.
     */
    public function recomputeTotals(): void
    {
        $subtotal = (float) $this->lines()->sum('amount');
        $tax = (float) $this->taxes()->sum('amount');
        $exactTotal = $subtotal + $tax;

        $currency = \App\Domain\Configuration\Models\Currency::resolveFor(
            $this->establishment_id,
            $this->currency,
        );
        $rounding = $currency->roundTotal($exactTotal);

        $balance = max(0, $rounding['rounded'] - (float) $this->paid_amount);

        $this->update([
            'subtotal' => $subtotal,
            'tax_total' => $tax,
            'total' => $rounding['rounded'],
            'rounding_adjustment' => $rounding['adjustment'],
            'balance' => $balance,
            'status' => $balance === 0 && $rounding['rounded'] > 0 ? self::STATUS_PAID : $this->status,
        ]);
    }
}
