<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Folio;

use App\Domain\Billing\Actions\Inputs\CreatePaymentInput;
use App\Domain\Billing\Actions\RecordPaymentAction;
use App\Domain\Folio\Actions\CloseFolioAction;
use App\Domain\Folio\Actions\Inputs\PostChargeInput;
use App\Domain\Folio\Actions\Inputs\PostPaymentInput;
use App\Domain\Folio\Actions\PostChargeAction;
use App\Domain\Folio\Actions\PostPaymentAction;
use App\Domain\Folio\Exceptions\FolioAlreadyClosedException;
use App\Domain\Folio\Exceptions\FolioNotBalancedException;
use App\Domain\Folio\Models\Folio;
use App\Domain\Folio\Models\FolioPayment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Folio\CloseFolioRequest;
use App\Http\Requests\Api\V1\Folio\PostFolioChargeRequest;
use App\Http\Requests\Api\V1\Folio\RecordFolioPaymentRequest;
use App\Http\Resources\FolioResource;
use Illuminate\Http\JsonResponse;

/**
 * Chantier 5, Lot 3 — premier point d'entrée autonome pour poster
 * une charge, encaisser un paiement ou clore un folio. Ces trois
 * opérations n'existaient jusqu'ici que noyées dans le parcours de
 * check-in/check-out (`CheckInOutController`, 300+ lignes) : ni la
 * remontée hors-ligne (`PowerSyncFoliosRepository`) ni le client
 * back-office (`FoliosClient`, déjà écrit contre ces URLs mais
 * jamais raccordé — 404 systématique) n'avaient de route à appeler.
 *
 * `establishment_id` n'est jamais pris du corps de la requête : il
 * est résolu depuis le folio lui-même, jamais depuis une valeur
 * cliente qui pourrait ne pas correspondre à son propriétaire réel.
 */
final class FolioController extends Controller
{
    public function __construct(
        private readonly PostChargeAction $postCharge,
        private readonly RecordPaymentAction $recordPayment,
        private readonly PostPaymentAction $postPayment,
        private readonly CloseFolioAction $closeFolio,
    ) {}

    /**
     * POST /establishment/folios/{id}/charges
     */
    public function postCharge(PostFolioChargeRequest $request, string $id): JsonResponse
    {
        $folio = Folio::query()->findOrFail($id);

        $charge = $this->postCharge->execute(PostChargeInput::fromArray([
            ...$request->validated(),
            'folio_id' => $folio->id,
            'posted_by_user_id' => (string) $request->user()?->getAuthIdentifier(),
        ]));

        return response()->json(['data' => $charge])->setStatusCode(201);
    }

    /**
     * POST /establishment/folios/{id}/payments — encaissement scopé
     * à un folio. Deux actions, jamais une seule : `RecordPaymentAction`
     * (Billing) crée l'écriture du grand livre, `PostPaymentAction`
     * (Folio) relie ce paiement au folio et réduit réellement son
     * solde — `RecordPaymentAction` seule ne touche jamais
     * `folios.balance_cents` (elle ne recalcule que les factures).
     * Les oublier revient à encaisser sans jamais solder le folio.
     *
     * Idempotence bout en bout : un rejeu avec la même clé fait
     * revenir `RecordPaymentAction` sur le même `Payment` — la
     * contrainte unique `(folio_id, payment_id)` de `FolioPayment`
     * empêcherait un second lien, vérifié explicitement pour ne
     * jamais dépendre d'une exception SQL pour ce cas normal.
     */
    public function recordPayment(RecordFolioPaymentRequest $request, string $id): JsonResponse
    {
        $folio = Folio::query()->findOrFail($id);
        $actorId = (string) $request->user()?->getAuthIdentifier();

        $payment = $this->recordPayment->execute(CreatePaymentInput::fromArray([
            ...$request->validated(),
            'establishment_id' => $folio->establishment_id,
            'folio_id' => $folio->id,
            'currency' => $request->validated('currency') ?? $folio->currency,
            'received_by_user_id' => $actorId,
        ]));

        $alreadyLinked = FolioPayment::query()
            ->where('folio_id', $folio->id)
            ->where('payment_id', $payment->id)
            ->exists();

        if (! $alreadyLinked) {
            $this->postPayment->execute(new PostPaymentInput(
                folio_id: $folio->id,
                payment_id: $payment->id,
                amount_cents: (int) round(((float) $payment->amount) * 100),
                currency: $payment->currency,
                posted_by_user_id: $actorId,
            ));
        }

        return response()->json([
            'data' => [
                'folio_id' => $folio->id,
                'payment_id' => $payment->id,
                'balance_cents' => $folio->fresh()->balance_cents,
            ],
        ])->setStatusCode(201);
    }

    /**
     * POST /establishment/folios/{id}/close
     *
     * Une remontée rejouée après coupure sur un folio déjà clos par
     * la même tentative n'est pas une erreur : le folio est dans
     * l'état attendu — traité comme un succès idempotent, jamais
     * comme un second échec. Un solde non nul reste un vrai rejet
     * (`FOLIO_NOT_BALANCED`, classe C — jamais absorbé silencieusement).
     */
    public function close(CloseFolioRequest $request, string $id): JsonResponse
    {
        $actorId = (string) $request->user()?->getAuthIdentifier();

        try {
            $folio = $this->closeFolio->execute($id, $actorId);
        } catch (FolioAlreadyClosedException) {
            $folio = Folio::query()->findOrFail($id);
        } catch (FolioNotBalancedException $e) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'FOLIO_NOT_BALANCED', 'message' => $e->getMessage()]],
            ], 422);
        }

        return (new FolioResource($folio))->response();
    }
}
