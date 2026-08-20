<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Events\SubscriptionInvoiceCreditNoteIssued;
use App\Domain\Subscription\Models\SubscriptionInvoice;
use App\Domain\Subscription\Models\SubscriptionInvoiceCreditNote;
use App\Domain\Subscription\Models\SubscriptionInvoiceSequence;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Émet un avoir sur une facture SaaS — le seul moyen de la corriger
 * (règle argent du dépôt : un document émis est immuable).
 *
 * Cette version couvre la correction complète (le cas réel visé :
 * une facture erronée). Le montant de l'avoir vaut toujours le
 * total de la facture d'origine, qui passe alors au statut
 * `void` — pas de crédit partiel dans ce lot (non demandé, non
 * modélisé côté écran).
 */
final class IssueSubscriptionInvoiceCreditNoteAction extends BaseAction
{
    public function __construct(
        private readonly NextSubscriptionInvoiceNumberAction $nextNumber,
    ) {}

    public function execute(SubscriptionInvoice $invoice, string $reason, ?string $actorId = null): SubscriptionInvoiceCreditNote
    {
        return $this->transaction(function () use ($invoice, $reason, $actorId): SubscriptionInvoiceCreditNote {
            if ($invoice->status === SubscriptionInvoice::STATUS_VOID) {
                throw ValidationException::withMessages([
                    'invoice' => 'Cette facture est déjà annulée par un avoir.',
                ]);
            }
            if (trim($reason) === '') {
                throw ValidationException::withMessages([
                    'reason' => 'Le motif de l\'avoir est requis.',
                ]);
            }

            $creditNote = SubscriptionInvoiceCreditNote::create([
                'number' => $this->nextNumber->execute(SubscriptionInvoiceSequence::TYPE_CREDIT_NOTE),
                'subscription_invoice_id' => $invoice->id,
                'reason' => $reason,
                'amount' => $invoice->total,
                'currency' => $invoice->currency,
                'issued_at' => Carbon::now(),
                'issued_by' => $actorId,
            ]);

            // La facture d'origine n'est jamais modifiée dans son
            // contenu (montants, lignes) — seul son statut change,
            // pour refléter qu'elle est désormais couverte par
            // l'avoir.
            $invoice->status = SubscriptionInvoice::STATUS_VOID;
            $invoice->save();

            $this->emit(new SubscriptionInvoiceCreditNoteIssued(
                invoice: $invoice->fresh(),
                creditNote: $creditNote,
                actorId: $actorId,
            ));

            return $creditNote;
        });
    }
}
