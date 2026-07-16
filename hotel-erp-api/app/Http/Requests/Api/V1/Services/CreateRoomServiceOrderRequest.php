<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Services;

use Illuminate\Foundation\Http\FormRequest;

final class CreateRoomServiceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['required', 'uuid'],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.item_id' => ['required', 'uuid'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0.01'],
            'lines.*.modifiers' => ['nullable', 'array'],
            'lines.*.modifiers.*' => ['string', 'max:64'],
            'lines.*.notes' => ['nullable', 'string', 'max:255'],
            'reservation_id' => ['nullable', 'uuid'],
            'guest_id' => ['nullable', 'uuid'],
            'guest_name' => ['nullable', 'string', 'max:128'],
            'room_id' => ['nullable', 'uuid'],
            'room_number' => ['nullable', 'string', 'max:32'],
            'priority' => ['nullable', 'in:NORMAL,EXPRESS,URGENT'],
            'channel' => ['nullable', 'in:STAFF,CLIENT_SELF_SERVICE'],
            'requested_for' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
