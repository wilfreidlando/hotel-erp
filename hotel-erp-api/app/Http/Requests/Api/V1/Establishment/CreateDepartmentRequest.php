<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Establishment;

use App\Domain\Establishment\Models\Department;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the payload for creating a new Department.
 *
 * The `code` must be unique per establishment. The `establishment_id`
 * can either be sent in the body, or resolved from the current
 * tenancy context (X-Establishment-Id header / middleware).
 */
final class CreateDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['nullable', 'uuid', 'exists:establishments,id'],
            'code' => [
                'required', 'string', 'max:32',
                Rule::in(['RECEPTION', 'HOUSEKEEPING', 'MAINTENANCE', 'FN_B', 'COMPTABILITE',
                          'RESERVATION', 'SECURITY', 'SPA', 'CONCIERGERIE', 'OTHER']),
            ],
            'name' => ['required', 'string', 'max:128'],
            'color' => ['nullable', 'string', 'max:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_operational' => ['nullable', 'boolean'],
            'settings' => ['nullable', 'array'],
        ];
    }
}
