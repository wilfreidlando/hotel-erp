<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Integration;

use Illuminate\Foundation\Http\FormRequest;

final class SetCredentialRequest extends FormRequest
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
            'value' => ['required', 'string', 'min:1', 'max:2048'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }
}
