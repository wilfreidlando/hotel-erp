<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Identity;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the update-user payload. PATCH semantics — every
 * field is `sometimes`.
 */
final class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = (string) $this->route('user');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:128'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email:rfc',
                'max:191',
                Rule::unique('users', 'email')
                    ->ignore($userId)
                    ->whereNull('deleted_at'),
            ],
            'locale' => ['sometimes', 'required', 'string', 'in:fr,en,es,de,it,pt'],
            'is_platform_admin' => ['sometimes', 'required', 'boolean'],
            'mfa_enabled' => ['sometimes', 'required', 'boolean'],
        ];
    }
}
