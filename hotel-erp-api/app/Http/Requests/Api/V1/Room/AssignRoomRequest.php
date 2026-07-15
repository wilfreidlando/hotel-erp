<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Room;

use Illuminate\Foundation\Http\FormRequest;

final class AssignRoomRequest extends FormRequest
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
            'reservation_id' => ['required', 'string', 'uuid'],
        ];
    }
}
