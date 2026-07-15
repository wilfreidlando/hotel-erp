<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Maintenance;

use App\Domain\Maintenance\Models\MaintenancePriority;
use Illuminate\Foundation\Http\FormRequest;

final class OpenMaintenanceTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $priorityValues = implode(',', array_column(MaintenancePriority::cases(), 'value'));

        return [
            'room_id' => ['required', 'string', 'uuid'],
            'title' => ['required', 'string', 'min:3', 'max:128'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'priority' => ['nullable', 'string', 'in:' . $priorityValues],
            'category' => ['nullable', 'string', 'max:64'],
            'assigned_to_user_id' => ['nullable', 'string', 'uuid'],
            'lamport_seq' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
