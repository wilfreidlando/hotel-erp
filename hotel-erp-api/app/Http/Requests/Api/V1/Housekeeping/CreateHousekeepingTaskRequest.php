<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Housekeeping;

use App\Domain\Housekeeping\Models\HousekeepingTaskStatus;
use App\Domain\Housekeeping\Models\HousekeepingTaskType;
use Illuminate\Foundation\Http\FormRequest;

/**
 * FormRequest for planning a housekeeping task.
 */
final class CreateHousekeepingTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $statusValues = implode(',', array_column(HousekeepingTaskStatus::cases(), 'value'));
        $typeValues = implode(',', array_column(HousekeepingTaskType::cases(), 'value'));

        return [
            'room_id' => ['required', 'uuid', 'exists:rooms,id'],
            'type' => ['nullable', 'string', 'in:' . $typeValues],
            'priority' => ['nullable', 'string', 'in:LOW,NORMAL,HIGH,URGENT'],
            'scheduled_date' => ['required', 'date'],
            'scheduled_window_start' => ['nullable', 'date_format:H:i'],
            'scheduled_window_end' => ['nullable', 'date_format:H:i'],
            'assigned_to_user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
