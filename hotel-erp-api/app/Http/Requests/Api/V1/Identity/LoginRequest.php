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
        // Sprint 6B-1.3: log every login attempt so we can see
        // whether the body is parsed (hang was traced to a
        // deadlock between the auth middleware and the
        // ScopeToCurrentEstablishment middleware).
        file_put_contents(
            'php://stderr',
            "\n[LoginRequest] ct=" . $this->headers->get('Content-Type')
            . " cl=" . $this->headers->get('Content-Length')
            . " body=" . substr($this->getContent() ?? '', 0, 80)
            . " all=" . json_encode($this->all())
            . "\n",
        );
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
            'password' => ['required', 'string', 'min:1', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:128'],
            'establishment_id' => ['nullable', 'uuid', 'exists:establishments,id'],
        ];
    }
}
