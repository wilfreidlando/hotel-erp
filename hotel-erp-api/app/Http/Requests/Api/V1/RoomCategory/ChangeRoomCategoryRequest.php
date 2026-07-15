<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\RoomCategory;

use Illuminate\Foundation\Http\FormRequest;

final class ChangeRoomCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, string|array<string>>
     */
    public function rules(): array
    {
        return [
            'room_id' => ['required', 'string', 'uuid'],
            'new_category_id' => ['required', 'string', 'uuid', 'different:room_id'],
            'reason' => ['nullable', 'string', 'max:256'],
        ];
    }
}
