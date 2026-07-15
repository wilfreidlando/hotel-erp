<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Room;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for updating a room.
 */
final class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'number' => ['sometimes', 'string', 'max:16'],
            'floor' => ['sometimes', 'integer', 'min:0', 'max:200'],
            'building' => ['sometimes', 'string', 'max:64'],
            'wing' => ['sometimes', 'string', 'max:64'],
            'area_sqm' => ['sometimes', 'numeric', 'min:0', 'max:99999'],
            'max_occupancy' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'bed_type' => ['sometimes', 'string', 'in:SINGLE,DOUBLE,TWIN,QUEEN,KING,SUITE'],
            'room_category_id' => ['sometimes', 'nullable', 'uuid', 'exists:room_categories,id'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'lamport_seq' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
