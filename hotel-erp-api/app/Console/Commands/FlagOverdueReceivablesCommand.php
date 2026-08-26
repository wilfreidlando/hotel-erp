<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\Receivable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * ADR-0063 — `Receivable` porte depuis toujours le docblock « Auto-created
 * when an invoice becomes overdue », jamais respecté faute de tout
 * appelant : `Receivable::create()` n'apparaissait nulle part dans le
 * dépôt. Même patron que `RequalifyOverdueNoShowsCommand` (Chantier 30) :
 * une commande planifiée transforme une règle jusqu'ici purement
 * déclarative en fait vérifié.
 *
 * Une facture devient une créance quand : elle porte un compte
 * débiteur (`city_ledger_account_id` non nul — seul un rattachement
 * à terme peut devenir en souffrance), son échéance (`due_at`) est
 * dépassée, elle n'est pas soldée (`status` != `paid`/`cancelled`/
 * `credited`), et aucune créance ouverte n'existe déjà pour elle.
 */
final class FlagOverdueReceivablesCommand extends \Illuminate\Console\Command
{
    protected $signature = 'billing:flag-overdue-receivables
        {--dry-run : Liste les factures qui produiraient une créance sans rien écrire}
        {--now= : Override l\'instant courant (format YYYY-MM-DD HH:MM), utile en test}';

    protected $description = 'Crée une créance pour toute facture rattachée à un compte débiteur dont l\'échéance est dépassée.';

    public function handle(): int
    {
        $now = $this->option('now')
            ? Carbon::parse($this->option('now'))
            : Carbon::now();

        // Chantier 30 (M6-É17) — sans TenancyContext ambiant (le cas
        // normal d'une commande planifiée), le scope tenant
        // d'`Invoice` (BelongsToTenant) ne trouverait jamais rien au
        // niveau Eloquent. `withoutTenancy()` lève ce scope, mais la
        // RLS Postgres (niveau stockage, indépendant) filtrerait
        // quand même à vide sans `app.bypass_rls` — cette commande
        // parcourt délibérément tous les établissements, jamais un
        // mécanisme qui neutralise le cloisonnement pour un appelant
        // applicatif.
        DB::statement("SELECT set_config('app.bypass_rls', 'true', false)");

        $overdueInvoices = Invoice::withoutTenancy()
            ->whereNotNull('city_ledger_account_id')
            ->whereNotNull('due_at')
            ->where('due_at', '<', $now)
            ->whereNotIn('status', [Invoice::STATUS_PAID, Invoice::STATUS_CANCELLED, Invoice::STATUS_CREDITED])
            ->whereDoesntHave('receivables', fn ($q) => $q->whereIn('status', [
                Receivable::STATUS_IN_COLLECTION,
                Receivable::STATUS_ESCALATED,
            ]))
            ->get();

        if ($this->option('dry-run')) {
            $this->table(
                ['Facture', 'Établissement', 'Échéance', 'Solde'],
                $overdueInvoices->map(fn (Invoice $i) => [
                    $i->id, $i->establishment_id, $i->due_at?->toDateString(), (string) $i->balance,
                ])->all(),
            );
            return self::SUCCESS;
        }

        $count = 0;
        foreach ($overdueInvoices as $invoice) {
            Receivable::create([
                'establishment_id' => $invoice->establishment_id,
                'invoice_id' => $invoice->id,
                'customer_name' => $invoice->customer_name,
                'amount' => $invoice->balance,
                'currency' => $invoice->currency ?? 'XAF',
                'days_overdue' => (int) $now->diffInDays($invoice->due_at, true),
                'status' => Receivable::STATUS_IN_COLLECTION,
                'reminder_count' => 0,
            ]);
            $count++;
        }

        $this->info(sprintf('%d créance(s) créée(s).', $count));
        return self::SUCCESS;
    }
}
