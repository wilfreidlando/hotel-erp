<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Actions\Inputs\CreateInvoiceInput;
use App\Domain\Billing\Events\InvoiceCreated;
use App\Domain\Billing\Models\CityLedgerAccount;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Folio\Models\Folio;
use App\Domain\Folio\Models\FolioCharge;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Sprint M2 — Consolidation auto des folios en factures au check-out.
 *
 * Appelé depuis {@see \App\Http\Controllers\Api\V1\Reservation\CheckInOutController}
 * juste après la clôture des folios. Génère une facture `draft` par
 * folio clos qui couvre :
 *   - toutes les charges du folio (room, taxes, extras)
 *   - agrégées par (tax_id, rate, inclusive) en lignes InvoiceTax
 *
 * ADR-0063 (25 août 2026) — corrige un défaut trouvé en construisant
 * le circuit compte débiteur : cette Action ne consolidait QUE le
 * folio le plus récemment clos (`orderByDesc('closed_at')->first()`),
 * jamais une boucle sur l'ensemble. Une réservation à plusieurs
 * folios (M3 — GUEST + CITY, par exemple) voyait donc les charges de
 * tous les folios sauf le dernier **jamais facturées**, silencieusement.
 * Chaque facture hérite désormais du rattachement compte débiteur de
 * SON folio d'origine (`Folio.city_ledger_account_id`, posé par
 * l'écran `FolioTypeSelector` à l'ouverture d'un folio `CITY`) — la
 * résolution ne remonte jamais depuis `reservation.partner_id`,
 * l'opérateur choisit explicitement quel folio va sur le compte de
 * l'entreprise.
 *
 * La facture reste en `draft` (non émise) — l'opérateur choisit
 * explicitement de l'émettre via `POST /billing/invoices/{id}/issue`.
 *
 * Idempotent : si une facture existe déjà pour un folio donné
 * (scope=STAY, folio_id=X), celle-ci est réutilisée telle quelle.
 *
 * DCD Module 14, l. 793 :
 *   "La facture finale est éditée avec le détail de toutes les
 *    consommations et taxes applicables."
 */
final class ConsolidateFolioIntoInvoiceAction extends BaseAction
{
    public function __construct(
        private readonly CreateInvoiceAction $createInvoice,
        private readonly EnsureCreditLimitNotExceededAction $ensureCreditLimit,
    ) {}

    /**
     * @return list<Invoice>
     */
    public function execute(
        Reservation $reservation,
        string $actorId,
        ?string $creditLimitOverrideReason = null,
    ): array {
        return $this->transaction(function () use ($reservation, $actorId, $creditLimitOverrideReason): array {
            $folios = $reservation->folios()
                ->where('status', 'CLOSED')
                ->orderBy('closed_at')
                ->get();

            $invoices = [];

            foreach ($folios as $folio) {
                $invoice = $this->consolidateOneFolio($reservation, $folio, $actorId, $creditLimitOverrideReason);
                if ($invoice !== null) {
                    $invoices[] = $invoice;
                }
            }

            return $invoices;
        });
    }

    private function consolidateOneFolio(
        Reservation $reservation,
        Folio $folio,
        string $actorId,
        ?string $creditLimitOverrideReason,
    ): ?Invoice {
        // Idempotency: existing stay invoice for THIS folio?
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

        $line = $reservation->lines()->first();

        /** @var CityLedgerAccount|null $account */
        $account = $folio->city_ledger_account_id !== null
            ? CityLedgerAccount::query()->find($folio->city_ledger_account_id)
            : null;

        // ADR-0063 — une facture rattachée à un compte débiteur n'est
        // pas payée immédiatement : elle reçoit l'échéance du compte
        // (`payment_terms_days`) plutôt que le repli générique à 30
        // jours (qui, lui, n'a jamais grand sens pour un folio GUEST
        // réglé au départ — inchangé ici pour ne pas élargir ce
        // correctif au-delà du compte débiteur).
        $dueAt = $account !== null
            ? Carbon::now()->addDays($account->payment_terms_days)->toIso8601String()
            : Carbon::now()->addDays(30)->toIso8601String();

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
            due_at: $dueAt,
            city_ledger_account_id: $account?->id,
            lines: $lines,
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

        // ADR-0063 / M12-12 — vérifié APRÈS création pour disposer du
        // total réel taxes comprises ; une exception ici annule toute
        // la transaction (facture et numérotation comprises, atomique
        // avec le reste du check-out), donc aucun trou de numérotation.
        if ($account !== null) {
            $this->ensureCreditLimit->execute(
                account: $account,
                additionalAmount: (string) $invoice->total,
                actorId: $actorId,
                overrideReason: $creditLimitOverrideReason,
            );
            $account->recomputeBalance();
        }

        $this->emit(new InvoiceCreated($invoice));

        return $invoice;
    }
}
