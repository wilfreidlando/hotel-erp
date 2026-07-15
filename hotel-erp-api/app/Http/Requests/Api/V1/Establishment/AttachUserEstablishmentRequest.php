<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Establishment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the payload for attaching a User to an Establishment.
 *
 * This creates a UserEstablishment pivot row. The user can then
 * authenticate and act under the assigned role. Roles are the same
 * as the ones used by the `user_establishment.role` column.
 */
final class AttachUserEstablishmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'establishment_id' => ['nullable', 'uuid', 'exists:establishments,id'],
            'role' => [
                'required', 'string', 'max:32',
                Rule::in(['admin', 'manager', 'director', 'reception', 'housekeeping',
                          'maintenance', 'accountant', 'rate_manager', 'pos_operator']),
            ],
            'department_id' => ['nullable', 'uuid', 'exists:departments,id'],
            'active' => ['nullable', 'boolean'],
        ];
    }
}
