<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Reservation;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for creating a reservation.
 *
 * Note: `idempotency_key` is optional but, when present, MUST be a
 * UUID. Server uses it to dedupe duplicate inserts from offline
 * retries (the Action performs a lookup first).
 */
final class CreateReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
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
            'guest_full_name' => ['required', 'string', 'max:200'],
            'guest_email' => ['nullable', 'email', 'max:200'],
            'guest_phone' => ['nullable', 'string', 'max:40'],
            'guest_locale' => ['nullable', 'string', 'max:8'],
            'guest_country_code' => ['nullable', 'string', 'size:2'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'adults' => ['nullable', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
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
        ];
    }
}
