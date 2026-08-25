<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Reservation;

use App\Http\Requests\Concerns\RequiresEstablishmentRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for creating a reservation.
 *
 * Note: `idempotency_key` is optional but, when present, MUST be a
 * UUID. Server uses it to dedupe duplicate inserts from offline
 * retries (the Action performs a lookup first).
 *
 * M9-27 — a reservation for a blacklisted guest is only allowed with
 * a traced managerial waiver (`blacklist_waiver_reason`). Per
 * `docs/01-metier/modules/M09-reservations.md §Rôles et
 * permissions` (« Confirmer malgré une liste noire | Chef de
 * réception ou directeur — tracé »), supplying a waiver reason
 * requires the `head_receptionist` or `director` role on the
 * establishment — same gate as `CheckInRequest::authorize()` for
 * M9-13. A user without either role who nonetheless submits a reason
 * is refused (403) rather than silently ignored — otherwise an
 * unauthorized reason would look accepted client-side while never
 * reaching {@see \App\Domain\Reservation\Actions\EnsureGuestNotBlacklistedAction}.
 */
final class CreateReservationRequest extends FormRequest
{
    use RequiresEstablishmentRole;

    public function authorize(): bool
    {
        if ($this->user() === null) {
            return false;
        }

        $reason = $this->input('blacklist_waiver_reason');
        if (is_string($reason) && trim($reason) !== '') {
            // Chantier 30 — M9-27 : le rôle habilité vient désormais de
            // RoleThreshold (`permission = 'waive_blacklist'`) si
            // l'établissement l'a configuré, sinon repli sur les deux
            // rôles catalogue historiques.
            return $this->authorizeWithRolesOrThreshold(
                ['head_receptionist', 'director'],
                'waive_blacklist',
            );
        }

        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:40'],
            // Chantier 21 — la liste n'acceptait que 5 valeurs
            // (DIRECT, OTA, BOOKING_ENGINE, AGENT, GROUP), alors que le
            // contrat client (`ReservationSource` domain-types,
            // M9-2 : « réception, téléphone, courriel, site, agence en
            // ligne, interface applicative, agence ») en porte 9,
            // WALK_IN inclus — le cas d'usage le plus fréquent d'un
            // hôtel camerounais était donc rejeté par toute création
            // de réservation walk-in réelle. Alignée sur l'union
            // `ReservationSource` (bug bloquant trouvé en câblant
            // l'écran de création, voir plan.md Chantier 21).
            'source' => ['nullable', 'string', 'in:DIRECT,PHONE,EMAIL,BOOKING_ENGINE,CHANNEL_MANAGER,OTA,WALK_IN,CORPORATE,TRAVEL_AGENT'],
            'channel' => ['nullable', 'string', 'max:64'],
            'guest_id' => ['nullable', 'uuid'],
            // Chantier 14 (M12-4) — partenaire B2B rattaché ; le
            // contrat actif à la date d'arrivée, s'il en existe un,
            // impose son tarif négocié (voir CreateReservationAction).
            'partner_id' => ['nullable', 'uuid', 'exists:partners,id'],
            'guest_full_name' => ['required', 'string', 'max:200'],
            'guest_email' => ['nullable', 'email', 'max:200'],
            'guest_phone' => ['nullable', 'string', 'max:40'],
            'guest_locale' => ['nullable', 'string', 'max:8'],
            'guest_country_code' => ['nullable', 'string', 'size:2'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'adults' => ['nullable', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
            // Chantier 30 — M9, ChildrenPolicy : un âge par enfant.
            // La cohérence avec `children` se vérifie dans
            // `withValidator()`.
            'child_ages' => ['nullable', 'array'],
            'child_ages.*' => ['integer', 'min:0', 'max:17'],
            'infants' => ['nullable', 'integer', 'min:0', 'max:20'],
            'room_category_id' => ['nullable', 'uuid', 'exists:room_categories,id'],
            'rate_plan_id' => ['nullable', 'uuid', 'exists:rate_plans,id'],
            'currency' => ['nullable', 'string', 'size:3'],
            'special_requests' => ['nullable', 'string', 'max:2000'],
            'metadata' => ['nullable', 'array'],
            'created_offline' => ['nullable', 'boolean'],
            'terminal_id' => ['nullable', 'string', 'max:64'],
            'idempotency_key' => ['nullable', 'uuid'],
            'lamport_seq' => ['nullable', 'integer', 'min:0'],
            // Chantier 5, Lot 7 — id client (création hors-ligne).
            'id' => ['nullable', 'uuid'],
            // M9-27 — dérogation managériale tracée à la liste noire
            // du client. Sans ce champ, une réservation pour un
            // client en liste noire (`guest_id` fourni) est refusée
            // (422, BLACKLISTED_GUEST).
            'blacklist_waiver_reason' => ['nullable', 'string', 'max:200'],
            // Chantier 28 — M8-14/15 : validité/quota/plancher vérifiés
            // par ApplyPromoCodeAction (via QuoteReservationAction),
            // pas ici.
            'promo_code' => ['nullable', 'string', 'max:64'],
        ];
    }

    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->after(function (\Illuminate\Validation\Validator $v): void {
            $ages = $this->input('child_ages');
            if (! is_array($ages)) {
                return;
            }
            $childrenInput = $this->input('children');
            $expected = is_numeric($childrenInput) ? (int) $childrenInput : 0;
            if (count($ages) !== $expected) {
                $v->errors()->add(
                    'child_ages',
                    "Le nombre d'âges fournis doit correspondre au nombre d'enfants ({$expected}).",
                );
            }
        });
    }
}
