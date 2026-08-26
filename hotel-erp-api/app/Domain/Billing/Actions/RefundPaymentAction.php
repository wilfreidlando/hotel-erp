<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Actions\Inputs\CreatePaymentInput;
use App\Domain\Billing\Events\PaymentRefunded;
use App\Domain\Billing\Exceptions\PaymentNotRefundableException;
use App\Domain\Billing\Exceptions\RefundMethodNotAllowedException;
use App\Domain\Billing\Models\Payment;
use App\Domain\Configuration\Models\RefundPolicy;
use App\Domain\Folio\Actions\Inputs\PostPaymentInput;
use App\Domain\Folio\Actions\PostPaymentAction;
use App\Domain\Support\BaseAction;

/**
 * Chantier 30 (25 août 2026) — M6-É1 : `RefundPolicy` construite mais
 * jamais consommée. Remplace au passage le seul point d'entrée
 * existant (`BillingController::refundPayment()`), qui mutait
 * directement le paiement d'origine — exactement le défaut que
 * `PaymentRefunded` documentait déjà lui-même sans que personne ne le
 * corrige : « Previously the refund flow modified the original
 * payment row (destructive)... The new pattern: keep the original
 * Payment as captured, emit this event with the refunded payment. »
 * C11/règle métier « écrire un fait, jamais un solde » : le paiement
 * d'origine ne bouge jamais — un remboursement est une nouvelle
 * ligne, montant négatif, `kind=REFUND`, réutilisant
 * `RecordPaymentAction` (le seul point d'entrée du grand livre) pour
 * que `Invoice.paid_amount`/`status` restent recalculés par le même
 * chemin que tout autre mouvement d'argent.
 *
 * `RefundPolicy` (si active) ne restreint que le **moyen** de
 * remboursement (`allowed_refund_methods` — vide ou absente =
 * permissif, aucune contrainte, même patron que Garantie/
 * Modification plus tôt dans ce chantier). `processing_delay_days`
 * reste informationnel : aucun flux asynchrone n'existe pour
 * différer un remboursement, rien à appliquer ici tant qu'un tel
 * flux n'est pas construit — signalé, non inventé.
 */
final class RefundPaymentAction extends BaseAction
{
    public function __construct(
        private readonly RecordPaymentAction $recordPayment,
        private readonly PostPaymentAction $postPayment,
    ) {}

    public function execute(
        Payment $original,
        string $reason,
        string $actorId,
        ?string $amount = null,
        ?string $method = null,
    ): Payment {
        return $this->transaction(function () use ($original, $reason, $actorId, $amount, $method): Payment {
            if ($original->status !== Payment::STATUS_CAPTURED) {
                throw new PaymentNotRefundableException($original->id, $original->status);
            }

            $refundAmount = $amount ?? $original->amount;
            if (bccomp($refundAmount, $original->amount, 2) > 0) {
                throw new \InvalidArgumentException(
                    'Refund amount cannot exceed the original payment amount.',
                );
            }

            $refundMethod = $method ?? $original->method;

            $policy = RefundPolicy::query()
                ->where('establishment_id', $original->establishment_id)
                ->where('is_active', true)
                ->first();

            if ($policy !== null && ! empty($policy->allowed_refund_methods)) {
                $allowed = $policy->allowed_refund_methods;
                $matchesOriginal = $refundMethod === $original->method
                    && in_array('original_payment_method', $allowed, true);
                if (! $matchesOriginal && ! in_array($refundMethod, $allowed, true)) {
                    throw new RefundMethodNotAllowedException($refundMethod, $allowed);
                }
            }

            $refund = $this->recordPayment->execute(new CreatePaymentInput(
                establishment_id: $original->establishment_id,
                method: $refundMethod,
                amount: bcmul($refundAmount, '-1', 2),
                currency: $original->currency,
                folio_id: $original->folio_id,
                invoice_id: $original->invoice_id,
                split_invoice_id: $original->split_invoice_id,
                kind: Payment::KIND_REFUND,
                received_by_user_id: $actorId,
                notes: $reason,
            ));

            // M30-É16 — trouvé en construisant le dépôt de groupe
            // (M9-É30) : RecordPaymentAction seule ne met jamais à
            // jour le solde du folio, uniquement Invoice. Un
            // remboursement ciblant un folio doit enchaîner
            // PostPaymentAction, même patron que
            // FolioController::recordPayment() — le montant négatif
            // du remboursement, appliqué via Folio::applyPayment()
            // (`balance -= montant`), relève correctement le solde
            // dû d'autant, sans logique de signe dédiée ici.
            if ($original->folio_id !== null) {
                $this->postPayment->execute(new PostPaymentInput(
                    folio_id: $original->folio_id,
                    payment_id: $refund->id,
                    amount_cents: (int) round(((float) $refund->amount) * 100),
                    currency: $refund->currency,
                    posted_by_user_id: $actorId,
                ));
            }

            $this->emit(new PaymentRefunded(
                refundedPayment: $refund,
                reason: $reason,
                actorId: $actorId,
            ));

            return $refund;
        });
    }
}
