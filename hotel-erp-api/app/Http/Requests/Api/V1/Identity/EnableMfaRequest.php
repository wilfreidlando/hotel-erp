<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Identity;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the MFA-enable request. The caller must re-enter
 * their current password to confirm enrollment (defense in depth
 * against a stolen session token being used to lock out the
 * legitimate user).
 */
final class EnableMfaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, string|array<string>>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'min:8', 'max:128'],
        ];
    }
}
