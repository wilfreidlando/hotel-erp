<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Rate;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for syncing room categories on a rate
 * plan. The endpoint replaces the pivot (`sync` semantics):
 * the caller sends the desired end-state and the server
 * reconciles the rows.
 */
final class AttachRoomCategoriesRequest extends FormRequest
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
            'room_category_ids' => ['required', 'array', 'min:1'],
            'room_category_ids.*' => ['required', 'string', 'uuid', 'exists:room_categories,id'],
        ];
    }
}
