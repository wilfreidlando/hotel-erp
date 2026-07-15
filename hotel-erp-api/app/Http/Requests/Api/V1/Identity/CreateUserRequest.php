<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Identity;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the create-user payload.
 *
 * The endpoint is admin-only — the policy layer (UserPolicy::create)
 * enforces that, this class only handles the input shape.
 */
final class CreateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:191', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:128'],
            'password' => ['nullable', 'string', 'min:12', 'max:255'],
            'locale' => ['nullable', 'string', 'in:fr,en,es,de,it,pt'],
            'is_platform_admin' => ['nullable', 'boolean'],
            'mfa_enabled' => ['nullable', 'boolean'],
        ];
    }
}
