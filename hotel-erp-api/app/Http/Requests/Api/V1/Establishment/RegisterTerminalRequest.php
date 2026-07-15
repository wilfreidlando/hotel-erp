<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Establishment;

use App\Domain\Establishment\Models\Terminal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the payload for registering a new Terminal.
 *
 * Registration is a privileged action: only admin/manager/director
 * roles on the establishment can register a new device. The form
 * request accepts the device metadata and the (optional) capabilities.
 */
final class RegisterTerminalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['nullable', 'uuid', 'exists:establishments,id'],
            'department_id' => ['nullable', 'uuid', 'exists:departments,id'],
            'name' => ['required', 'string', 'max:128'],
            'type' => [
                'required', 'string',
                Rule::in([
                    Terminal::TYPE_RECEPTION,
                    Terminal::TYPE_RESTAURANT_POS,
                    Terminal::TYPE_BAR_POS,
                    Terminal::TYPE_HOUSEKEEPING,
                    Terminal::TYPE_MAINTENANCE,
                    Terminal::TYPE_CAISSE,
                    Terminal::TYPE_KIOSK,
                    Terminal::TYPE_MANAGEMENT,
                ]),
            ],
            'device_id' => ['required', 'string', 'max:128', 'unique:terminals,device_id'],
            'platform' => ['nullable', 'string', 'in:ios,android,windows,web,linux,macos'],
            'app_version' => ['nullable', 'string', 'max:16'],
            'capabilities' => ['nullable', 'array'],
        ];
    }
}
