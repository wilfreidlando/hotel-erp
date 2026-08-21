<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A recurring SaaS invoice for a subscription period.
 *
 * Vol.1 §Module 7:
 *   "Facturation récurrente de l'abonnement SaaS (mensuelle ou
 *    annuelle), avec historique des factures et moyens de paiement
 *    de l'éditeur."
 *
 * Distinct from the operational invoicing of the hotel's guests
 * to its end customers (Module 30, "Facturation"). The two flows
 * never share a code path.
 *
 * @property string $id
 * @property string $subscription_id
 * @property string $number
 * @property \Illuminate\Support\Carbon $period_start
 * @property \Illuminate\Support\Carbon $period_end
 * @property string $subtotal
 * @property string $tax
 * @property string $total
 * @property string $currency
 * @property string $status                          pending | paid | overdue | void
 * @property \Illuminate\Support\Carbon|null $issued_at
 * @property \Illuminate\Support\Carbon|null $due_at
 * @property \Illuminate\Support\Carbon|null $paid_at
 * @property string|null $payment_method
 * @property array<string,mixed>|null $line_items
 */
class SubscriptionInvoice extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'subscription_invoices';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_OVERDUE = 'overdue';
    public const STATUS_VOID = 'void';

    protected $fillable = [
        'subscription_id',
        'number',
        'period_start',
        'period_end',
        'subtotal',
        'tax',
        'total',
        'currency',
        'status',
        'issued_at',
        'due_at',
        'paid_at',
        'payment_method',
        'line_items',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'issued_at' => 'datetime',
        'due_at' => 'datetime',
        'paid_at' => 'datetime',
        // decimal:4 (au lieu de 2) — ne pas figer un nombre de
        // décimales d'affichage dans le stockage ; XAF (0 décimale)
        // et d'autres devises se formatent à l'écran via
        // `formatCurrency`, jamais ici.
        'subtotal' => 'decimal:4',
        'tax' => 'decimal:4',
        'total' => 'decimal:4',
        'line_items' => 'array',
    ];

    public function subscription(): BelongsTo
    {
        // Subscription porte un global scope `group_id = current_group_id`
        // (cf. BelongsToGroup). En contexte plateforme cross-groupe, ce
        // scope est absent — la relation retourne null silencieusement.
        // On bypasse le scope pour que l'eager-load via
        // `with('subscription')` fonctionne partout (liste et détail).
        return $this->belongsTo(Subscription::class)
            ->withoutGlobalScope(\App\Support\Tenancy\GroupScope::class);
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(SubscriptionInvoiceCreditNote::class);
    }
}
