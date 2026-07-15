<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Room;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for creating a room.
 */
final class CreateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'number' => ['required', 'string', 'max:16'],
            'floor' => ['nullable', 'integer', 'min:0', 'max:200'],
            'building' => ['nullable', 'string', 'max:64'],
            'wing' => ['nullable', 'string', 'max:64'],
            'area_sqm' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'max_occupancy' => ['nullable', 'integer', 'min:1', 'max:20'],
            'bed_type' => ['nullable', 'string', 'in:SINGLE,DOUBLE,TWIN,QUEEN,KING,SUITE'],
            'room_category_id' => ['nullable', 'uuid', 'exists:room_categories,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'created_offline' => ['nullable', 'boolean'],
            'terminal_id' => ['nullable', 'string', 'max:64'],
        ];
    }
}
