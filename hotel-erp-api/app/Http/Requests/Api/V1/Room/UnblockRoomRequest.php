<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Room;

use App\Domain\Room\Models\RoomStatus;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a room unblock request. All fields are optional with sensible
 * defaults at the action layer.
 */
final class UnblockRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $statusValues = implode(',', array_column(RoomStatus::cases(), 'value'));

        return [
            'target_status' => ['nullable', 'string', 'in:' . $statusValues],
            'reason' => ['nullable', 'string', 'max:500'],
            'terminal_id' => ['nullable', 'string', 'max:64'],
            'lamport_seq' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
