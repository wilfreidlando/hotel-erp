<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Identity;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the login payload.
 *
 * The FormRequest does NOT authorize (the endpoint is public).
 * Validation lives here, not in the controller, not in the
 * action.
 */
final class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // public endpoint
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
            'password' => ['required', 'string', 'min:1', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:128'],
            'establishment_id' => ['nullable', 'uuid', 'exists:establishments,id'],
        ];
    }
}
