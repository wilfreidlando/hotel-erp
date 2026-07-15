<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\RoomCategory;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for syncing equipment to a room category.
 */
final class AttachEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'equipment_ids' => ['required', 'array'],
            'equipment_ids.*' => ['required', 'integer', 'exists:equipment,id'],
        ];
    }
}
