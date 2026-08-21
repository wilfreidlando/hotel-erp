<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Sync;

use App\Domain\Reservation\Actions\Inputs\SyncReservationInput;
use App\Domain\Reservation\Actions\UpsertReservationAction;
use App\Domain\Reservation\Exceptions\BlacklistedGuestException;
use App\Domain\Reservation\Exceptions\ReservationConflictException;
use App\Domain\Reservation\Exceptions\ReservationUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Reservation\ReservationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * PowerSync offline sync endpoint for reservations.
 *
 * Idempotent upsert (per-row UUID + lamport_seq). Le cas le plus
 * difficile du chantier 5 (fiche M9 §Comportement hors-ligne) : une
 * réservation créée hors-ligne consomme une ressource partagée — la
 * catégorie a pu être entièrement vendue par un autre canal pendant
 * la coupure. `UpsertReservationAction` revalide donc la disponibilité
 * avant d'accepter toute création ou tout déplacement de séjour
 * (M9-6/M9-7/M9-É8), en plus du conflit LWW déjà géré sur la ligne
 * elle-même.
 *
 * Chantier 5, Lot 7 (ADR-0050 §2.3/§2.4) :
 *   - Chaque ligne du lot apparaît exactement une fois, soit dans
 *     `entities` (acceptée), soit dans `rejected` (avec `reason_code`
 *     stable) — jamais absente des deux. Corrige la forme de réponse
 *     `{synced, conflicts, reservations, conflict_details}`
 *     d'origine, incompatible avec le contrat générique déjà posé
 *     pour Chambres (Lot 2).
 *   - Plus de transaction unique enveloppant tout le lot : chaque
 *     Action se transactionne déjà elle-même
 *     (`BaseAction::transaction()`) — une ligne poison ne doit
 *     jamais faire échouer des lignes sans rapport entre elles.
 *
 * POST /api/v1/establishment/sync/reservations
 * Body: { reservations: [...], terminal_id: "..." }
 */
final class SyncReservationsController extends Controller
{
    public function __construct(
        private readonly UpsertReservationAction $upsertAction,
    ) {}

    public function upsert(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reservations' => ['required', 'array', 'min:1', 'max:500'],
            'reservations.*.id' => ['nullable', 'uuid'],
            'reservations.*.reference' => ['required', 'string', 'max:40'],
            // Chantier 21 — même correction que CreateReservationRequest :
            // alignée sur l'union `ReservationSource` (9 valeurs, WALK_IN
            // inclus) plutôt que la liste tronquée d'origine.
            'reservations.*.source' => ['nullable', 'string', 'in:DIRECT,PHONE,EMAIL,BOOKING_ENGINE,CHANNEL_MANAGER,OTA,WALK_IN,CORPORATE,TRAVEL_AGENT'],
            'reservations.*.channel' => ['nullable', 'string', 'max:64'],
            'reservations.*.guest_id' => ['nullable', 'uuid'],
            'reservations.*.guest_full_name' => ['required', 'string', 'max:200'],
            'reservations.*.guest_email' => ['nullable', 'email'],
            'reservations.*.guest_phone' => ['nullable', 'string', 'max:40'],
            'reservations.*.guest_locale' => ['nullable', 'string', 'max:8'],
            'reservations.*.guest_country_code' => ['nullable', 'string', 'size:2'],
            'reservations.*.check_in_date' => ['required', 'date'],
            'reservations.*.check_out_date' => ['required', 'date', 'after:check_in_date'],
            'reservations.*.adults' => ['nullable', 'integer'],
            'reservations.*.children' => ['nullable', 'integer'],
            'reservations.*.infants' => ['nullable', 'integer'],
            'reservations.*.room_category_id' => ['nullable', 'uuid'],
            'reservations.*.rate_plan_id' => ['nullable', 'uuid'],
            'reservations.*.currency' => ['nullable', 'string', 'size:3'],
            'reservations.*.status' => ['nullable', 'string', 'in:DRAFT,PENDING,CONFIRMED,GUARANTEED,CHECKED_IN,CHECKED_OUT,CANCELLED,NO_SHOW'],
            'reservations.*.special_requests' => ['nullable', 'string'],
            'reservations.*.metadata' => ['nullable', 'array'],
            'reservations.*.created_offline' => ['nullable', 'boolean'],
            'reservations.*.terminal_id' => ['nullable', 'string', 'max:64'],
            'reservations.*.synced_at' => ['nullable', 'date'],
            'reservations.*.lamport_seq' => ['nullable', 'integer'],
            'reservations.*.idempotency_key' => ['nullable', 'uuid'],
            // M9-27/M9-É17 — même champ, même limite (200 caractères)
            // que `CreateReservationRequest::rules()` côté guichet en
            // ligne : la dérogation managériale tracée à la liste
            // noire du client doit pouvoir être fournie dès la prise
            // hors-ligne, pas seulement régularisée après coup.
            'reservations.*.blacklist_waiver_reason' => ['nullable', 'string', 'max:200'],
            'terminal_id' => ['nullable', 'string', 'max:64'],
        ]);

        $terminalId = $validated['terminal_id'] ?? null;
        // M9-É17 — l'utilisateur authentifié qui effectue la remontée
        // (session Sanctum réelle sur ce poste) alimente
        // `created_by_user_id`, requis pour tracer *qui* accorde une
        // dérogation liste noire. Même source, même correctif que
        // `SyncRoomsController::$actorId` (M-EX-13, 9 août 2026) :
        // sans lui, une chaîne vide finit dans une colonne UUID
        // (`blacklist_waived_by_user_id`) et échoue en base.
        $actorId = (string) $request->user()?->getAuthIdentifier();
        $entities = [];
        $rejected = [];

        foreach ($validated['reservations'] as $row) {
            $input = SyncReservationInput::fromPayload($row, $terminalId, $actorId);
            try {
                $entities[] = $this->upsertAction->execute($input);
            } catch (ReservationConflictException $e) {
                $rejected[] = [
                    'id' => $row['id'] ?? null,
                    'reason_code' => 'LAMPORT_CONFLICT',
                    'message' => 'Cette réservation a été modifiée depuis un autre poste ; votre saisie locale est plus ancienne.',
                    'server_lamport_seq' => $e->reservation->lamport_seq,
                ];
            } catch (ReservationUnavailableException $e) {
                $rejected[] = [
                    'id' => $row['id'] ?? null,
                    'reason_code' => 'BUSINESS_REJECTION',
                    'message' => 'Plus aucune chambre disponible dans cette catégorie pour ce séjour.',
                    'alternative' => null,
                ];
            } catch (BlacklistedGuestException $e) {
                // M9-26/M9-27/M9-É17 — même refus typé que le guichet
                // en ligne (422 BLACKLISTED_GUEST), sous la forme de
                // rejet de la remontée plutôt qu'une exception HTTP :
                // le client est déjà au comptoir, un chef de
                // réception ou un directeur doit fournir
                // `blacklist_waiver_reason` pour que la réservation
                // soit acceptée au prochain essai.
                $rejected[] = [
                    'id' => $row['id'] ?? null,
                    'reason_code' => 'BLACKLISTED_GUEST',
                    'message' => 'Le client de cette réservation est signalé en liste noire de l\'établissement ; une dérogation managériale tracée (blacklist_waiver_reason, chef de réception ou directeur) est requise pour la créer.',
                ];
            }
        }

        return response()->json([
            'data' => [
                'synced' => count($entities),
                'entities' => ReservationResource::collection(collect($entities)),
                'rejected' => $rejected,
            ],
        ]);
    }
}
