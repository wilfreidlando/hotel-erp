<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Reservation;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ADR-0063 — validation du payload de création d'une réservation de
 * groupe. La dérogation liste noire n'est volontairement pas exposée
 * ici : si une chambre du groupe cible un client en liste noire, la
 * création entière échoue (comportement tout-ou-rien de
 * `CreateGroupReservationAction`) plutôt que d'introduire une
 * dérogation de niveau groupe non demandée.
 */
final class CreateGroupReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:40'],
            'organizer_name' => ['required', 'string', 'max:200'],
            'organizer_guest_id' => ['nullable', 'uuid'],
            'organizer_email' => ['nullable', 'email', 'max:200'],
            'organizer_phone' => ['nullable', 'string', 'max:40'],
            'organizer_locale' => ['nullable', 'string', 'max:10'],
            'organizer_country_code' => ['nullable', 'string', 'size:2'],
            'source' => ['nullable', 'string', 'max:32'],
            'channel' => ['nullable', 'string', 'max:64'],
            'currency' => ['nullable', 'string', 'size:3'],
            'partner_id' => ['nullable', 'uuid'],
            // ADR-0063 — dépôt requis si GroupBookingPolicy.deposit_required_percent l'exige et que le seuil est atteint.
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'deposit_method' => ['nullable', 'in:CASH,CARD,BANK_TRANSFER,CHECK,VOUCHER,ONLINE_GATEWAY'],
            'rooms' => ['required', 'array', 'min:1'],
            'rooms.*.room_category_id' => ['nullable', 'uuid'],
            'rooms.*.rate_plan_id' => ['nullable', 'uuid'],
            'rooms.*.check_in_date' => ['required', 'date'],
            'rooms.*.check_out_date' => ['required', 'date', 'after:rooms.*.check_in_date'],
            'rooms.*.adults' => ['required', 'integer', 'min:1', 'max:20'],
            'rooms.*.children' => ['nullable', 'integer', 'min:0', 'max:20'],
            'rooms.*.child_ages' => ['nullable', 'array'],
            'rooms.*.child_ages.*' => ['integer', 'min:0', 'max:17'],
            'rooms.*.guest_full_name' => ['nullable', 'string', 'max:200'],
            'rooms.*.guest_id' => ['nullable', 'uuid'],
            'rooms.*.guest_email' => ['nullable', 'email', 'max:200'],
            'rooms.*.guest_phone' => ['nullable', 'string', 'max:40'],
        ];
    }
}
