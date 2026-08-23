<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Actions\Inputs\CreateInvoiceInput;
use App\Domain\Billing\Events\InvoiceCreated;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Folio\Models\Folio;
use App\Domain\Folio\Models\FolioCharge;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Sprint M2 — Consolidation auto d'un folio en facture au check-out.
 *
 * Appelé depuis {@see \App\Http\Controllers\Api\V1\Reservation\CheckInOutController}
 * juste après la clôture du folio. Génère une facture `draft`
 * consolidée qui couvre :
 *   - toutes les charges du folio (room, taxes, extras)
 *   - agrégées par (tax_id, rate, inclusive) en lignes InvoiceTax
 *
 * La facture reste en `draft` (non émise) — l'opérateur choisit
 * explicitement de l'émettre via `POST /billing/invoices/{id}/issue`.
 *
 * Idempotent : si une facture existe déjà pour ce folio (scope=STAY,
 * folio_id=X), retourne celle-ci.
 *
 * DCD Module 14, l. 793 :
 *   "La facture finale est éditée avec le détail de toutes les
 *    consommations et taxes applicables."
 */
final class ConsolidateFolioIntoInvoiceAction extends BaseAction
{
    public function __construct(
        private readonly CreateInvoiceAction $createInvoice,
    ) {}

    public function execute(Reservation $reservation): ?Invoice
    {
        return $this->transaction(function () use ($reservation): ?Invoice {
            $folio = $reservation->folios()
                ->where('status', 'CLOSED')
                ->orderByDesc('closed_at')
                ->first();

            if ($folio === null) {
                return null;
            }

            // Idempotency: existing stay invoice?
            $existing = Invoice::query()
                ->where('folio_id', $folio->id)
                ->where('scope', 'STAY')
                ->first();
            if ($existing !== null) {
                return $existing;
            }

            $charges = FolioCharge::query()
                ->where('folio_id', $folio->id)
                ->orderBy('occurred_at')
                ->get();

            if ($charges->isEmpty()) {
                return null;
            }

            $lines = $charges->map(fn (FolioCharge $c): array => [
                'source' => $c->source,
                'source_id' => $c->id,
                'description' => $c->description,
                'quantity' => (float) $c->quantity,
                'unit_price' => ((float) $c->unit_price_cents) / 100,
                'tax_rate' => 0.0, // overridden by tax_id aggregation
                'tax_id' => $c->tax_id,
                'tax_inclusive' => false,
                'service_date' => $c->occurred_at?->toDateString(),
            ])->all();

            $firstCharge = $charges->first();
            $line = $reservation->lines()->first();

            $input = new CreateInvoiceInput(
                establishment_id: $reservation->establishment_id,
                customer_id: $reservation->guest_id,
                customer_kind: 'GUEST',
                customer_name: $line?->guest_full_name ?? 'Guest '.$reservation->id,
                customer_address: null,
                customer_tax_id: null,
                folio_id: $folio->id,
                reservation_id: $reservation->id,
                scope: 'STAY',
                // Chantier 10 (23 août 2026) — `$lines` est déjà un
                // tableau (`->all()` appliqué ligne 81, à la fin du
                // `map()`) : rappeler `->all()` ici levait "Call to a
                // member function all() on array" à chaque check-out
                // d'un folio non vide, empêchant TOUTE clôture réelle
                // — déjà signalé sans être creusé (M09-reservations.md,
                // « cause non creusée dans ce lot »), fermé ici.
                lines: $lines,
                // Chantier 10 (23 août 2026) — `CreateInvoiceInput::$due_at`
                // attend `?string` (transmis tel quel au cast `datetime`
                // du modèle) ; un objet `Carbon` levait un `TypeError`
                // juste après le correctif ci-dessus, même symptôme
                // (aucun check-out avec charges n'avait jamais abouti).
                due_at: Carbon::now()->addDays(30)->toIso8601String(),
                city_ledger_account_id: null,
                notes: sprintf(
                    'Facture de séjour générée automatiquement (folio %s, %s charges)',
                    $folio->id,
                    $charges->count(),
                ),
                number_prefix: null,
                number_padding: null,
                number_reset: null,
            );

            $invoice = $this->createInvoice->execute($input);

            $this->emit(new InvoiceCreated($invoice));

            return $invoice;
        });
    }
}