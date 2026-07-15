<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Identity;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Validates the accept-invitation payload. The endpoint is public
 * — the token is the proof of authorisation.
 */
final class AcceptInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'min:8', 'max:512'],
            'name' => ['nullable', 'string', 'max:128'],
            'password' => [
                'required',
                'string',
                Password::min(12)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
                'max:255',
            ],
            'locale' => ['nullable', 'string', 'in:fr,en,es,de,it,pt'],
        ];
    }
}
