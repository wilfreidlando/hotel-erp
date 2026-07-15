<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Identity;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the invite-user payload.
 */
final class InviteUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
            'name' => ['nullable', 'string', 'max:128'],
            'establishment_id' => ['required', 'uuid', 'exists:establishments,id'],
            'role_id' => ['required', 'uuid', 'exists:roles,id'],
            'locale' => ['nullable', 'string', 'in:fr,en,es,de,it,pt'],
            'ttl_hours' => ['nullable', 'integer', 'between:1,168'], // up to 7 days
        ];
    }
}
