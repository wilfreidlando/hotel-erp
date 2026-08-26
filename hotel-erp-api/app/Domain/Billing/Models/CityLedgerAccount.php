<?php

declare(strict_types=1);

namespace App\Domain\Billing\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Partner\Models\Partner;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 30 — City ledger account (deferred billing for partner companies).
 *
 * Vol.1 §Module 30 — corporate clients can run a tab against a
 * pre-approved credit limit. Invoices are issued against this account
 * and reconciled periodically.
 */
class CityLedgerAccount extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'city_ledger_accounts';

    protected $fillable = [
        'establishment_id', 'partner_id', 'credit_limit', 'balance',
        'payment_terms_days', 'is_active',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'balance' => 'decimal:2',
        'payment_terms_days' => 'integer',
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

    /**
     * Chantier 14 (M12-É1/X11) — `partner_id` existait depuis la
     * création de la table, sans relation ni clé étrangère : le
     * compte débiteur était structurellement orphelin.
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /** True when outstanding balance exceeds the credit limit. */
    public function isOverLimit(): bool
    {
        return (float) $this->balance > (float) $this->credit_limit;
    }

    /**
     * ADR-0063 — `balance` n'est jamais incrémenté/décrémenté en
     * place (« écrire un fait, jamais un solde », même règle déjà
     * appliquée à `Payment`/`Invoice::recomputeTotals()`). Recalculé
     * comme la somme des soldes des factures non annulées et non
     * soldées rattachées à ce compte — jamais muté directement
     * ailleurs. Persiste le résultat (comme `Invoice::recomputeTotals()`)
     * pour une lecture rapide, mais la valeur stockée n'est jamais que
     * le dernier calcul.
     */
    public function recomputeBalance(): void
    {
        $balance = (float) Invoice::query()
            ->where('city_ledger_account_id', $this->id)
            ->whereNotIn('status', [Invoice::STATUS_CANCELLED, Invoice::STATUS_PAID, Invoice::STATUS_CREDITED])
            ->get()
            ->sum(fn (Invoice $invoice): float => (float) $invoice->balance);

        $this->update(['balance' => $balance]);
    }
}
