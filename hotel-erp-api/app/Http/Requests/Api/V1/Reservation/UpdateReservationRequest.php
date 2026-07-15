<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Reservation;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for partially updating a reservation
 * (guest identity, notes, metadata). State transitions have their
 * own dedicated endpoints (confirm, cancel, no-show, ...).
 */
final class UpdateReservationRequest extends FormRequest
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
            'guest_full_name' => ['sometimes', 'string', 'max:200'],
            'guest_email' => ['sometimes', 'nullable', 'email', 'max:200'],
            'guest_phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'guest_locale' => ['sometimes', 'string', 'max:8'],
            'guest_country_code' => ['sometimes', 'nullable', 'string', 'size:2'],
            'adults' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'children' => ['sometimes', 'integer', 'min:0', 'max:20'],
            'infants' => ['sometimes', 'integer', 'min:0', 'max:20'],
            'special_requests' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'metadata' => ['sometimes', 'array'],
            'lamport_seq' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
