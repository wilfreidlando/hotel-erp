<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Integration;

use Illuminate\Foundation\Http\FormRequest;

final class CreateWebhookRequest extends FormRequest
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
            'event_pattern' => ['required', 'string', 'min:3', 'max:128'],
            'target_url' => ['required', 'url', 'max:512'],
            'secret' => ['nullable', 'string', 'min:32', 'max:64'],
            'is_active' => ['nullable', 'boolean'],
            'timeout_seconds' => ['nullable', 'integer', 'min:1', 'max:60'],
        ];
    }
}
