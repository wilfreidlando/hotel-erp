<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Identity;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the request-password-reset payload. The endpoint is
 * public; the response is always 200 even for unknown emails.
 */
final class RequestPasswordResetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
            'locale' => ['nullable', 'string', 'in:fr,en,es,de,it,pt'],
        ];
    }
}
