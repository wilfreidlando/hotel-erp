<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\RoomCategory;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for creating a room category.
 */
final class CreateRoomCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:128'],
            'description' => ['nullable', 'string', 'max:2000'],
            'commercial_description' => ['nullable', 'string', 'max:5000'],
            'standard_capacity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'base_rate' => ['nullable', 'numeric', 'min:0'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['string', 'url', 'max:512'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ];
    }
}
