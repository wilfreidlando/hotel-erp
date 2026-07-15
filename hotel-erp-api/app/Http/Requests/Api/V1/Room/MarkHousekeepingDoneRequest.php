<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Room;

use Illuminate\Foundation\Http\FormRequest;

final class MarkHousekeepingDoneRequest extends FormRequest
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
            'notes' => ['nullable', 'string', 'max:512'],
            'actual_minutes' => ['nullable', 'integer', 'min:1', 'max:480'],
            'terminal_id' => ['nullable', 'string', 'max:64'],
            'lamport_seq' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
