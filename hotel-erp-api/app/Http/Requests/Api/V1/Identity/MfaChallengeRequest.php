<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Identity;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the second step of the MFA login flow: the client
 * posts the one-time challenge token + the TOTP code from the
 * authenticator app.
 */
final class MfaChallengeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, string|array<string>>
     */
    public function rules(): array
    {
        return [
            'challenge_token' => ['required', 'string', 'min:32', 'max:128'],
            'code' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
            'device_name' => ['nullable', 'string', 'max:128'],
        ];
    }
}
