<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Room;

use App\Domain\Room\Models\BlockReason;
use App\Domain\Room\Models\RoomStatus;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a room block request.
 */
final class BlockRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $blockedStatusValues = implode(',', array_filter(
            array_column(RoomStatus::cases(), 'value'),
            static fn ($v) => str_starts_with($v, 'BLOCKED_') || $v === 'OUT_OF_ORDER',
        ));

        $blockReasonValues = implode(',', array_column(BlockReason::cases(), 'value'));

        return [
            'blocked_status' => ['nullable', 'string', 'in:' . $blockedStatusValues],
            'block_reason' => ['nullable', 'string', 'in:' . $blockReasonValues],
            'reason' => ['nullable', 'string', 'max:500'],
            'blocked_until' => ['nullable', 'date', 'after:now'],
            'terminal_id' => ['nullable', 'string', 'max:64'],
            'lamport_seq' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
