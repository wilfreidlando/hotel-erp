<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\RoomCategory;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for updating a room category.
 */
final class UpdateRoomCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:128'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'commercial_description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'standard_capacity' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:20'],
            'base_rate' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'photos' => ['sometimes', 'nullable', 'array'],
            'photos.*' => ['string', 'url', 'max:512'],
            'status' => ['sometimes', 'nullable', 'string', 'in:active,inactive'],
        ];
    }
}
