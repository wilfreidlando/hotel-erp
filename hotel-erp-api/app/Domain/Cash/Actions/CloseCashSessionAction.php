<?php

declare(strict_types=1);

namespace App\Domain\Cash\Actions;

use App\Domain\Billing\Models\Payment;
use App\Domain\Cash\Actions\Inputs\CloseCashSessionInput;
use App\Domain\Cash\Events\CashSessionClosed;
use App\Domain\Cash\Exceptions\CashSessionAlreadyClosedException;
use App\Domain\Cash\Models\CashSession;
use App\Domain\Support\BaseAction;

/**
 * Chantier 5, Lot 4 (M31-É2) — logique extraite de `PosController`.
 *
 * Solde théorique = fond de caisse + paiements en espèces reçus depuis
 * l'ouverture de la session (calcul déjà correct côté `PosController`,
 * repris tel quel — la duplication chez `BillingController` figeait
 * `closing_theoretical` à `opening_float` sans jamais sommer les
 * encaissements réels, un écart toujours faux dès la première vente ;
 * ce doublon mort est supprimé, jamais conservé comme alternative).
 *
 * Idempotente sur `close_idempotency_key` : un rejeu après coupure sur
 * une session déjà close par la même tentative renvoie la session
 * inchangée plutôt que d'échouer une seconde fois (M31-7 — une
 * session close est immuable, la ré-idempotence ne la modifie jamais).
 *
 * M31-É3 à É8 (seuil de validation, comptage par coupure, mouvements
 * hors encaissement, encaissements en attente, arrondi au multiple de
 * 25) restent hors périmètre de ce lot — non traités ici.
 */
final class CloseCashSessionAction extends BaseAction
{
    public function execute(CloseCashSessionInput $input, string $actorUserId): CashSession
    {
        return $this->transaction(function () use ($input, $actorUserId): CashSession {
            /** @var CashSession $session */
            $session = CashSession::query()->findOrFail($input->session_id);

            if (! $session->isOpen()) {
                if ($input->idempotency_key !== null
                    && $session->close_idempotency_key === $input->idempotency_key) {
                    return $session;
                }
                throw CashSessionAlreadyClosedException::forSession($session->id);
            }

            $cashPaid = (float) Payment::query()
                ->where('establishment_id', $session->establishment_id)
                ->where('method', 'CASH')
                ->whereBetween('received_at', [$session->opened_at, now()])
                ->sum('amount');
            $theoretical = (float) $session->opening_float + $cashPaid;
            $actual = (float) $input->closing_actual;
            $discrepancy = round($actual - $theoretical, 2);

            $session->update([
                'closing_actual' => $actual,
                'closing_theoretical' => $theoretical,
                'discrepancy' => $discrepancy,
                'status' => CashSession::STATUS_CLOSED,
                'closed_by_user_id' => $actorUserId,
                'closed_at' => now(),
                'notes' => $input->notes ?? $session->notes,
                'close_idempotency_key' => $input->idempotency_key,
            ]);

            $this->emit(new CashSessionClosed($session, $actorUserId));

            return $session->fresh();
        });
    }
}
