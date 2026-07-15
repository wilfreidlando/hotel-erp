<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Integration;

use App\Domain\Integration\Models\IntegrationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the payload for registering a new integration.
 */
final class RegisterIntegrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64'],
            'type' => ['required', 'string', Rule::enum(IntegrationType::class)],
            'description' => ['nullable', 'string', 'max:255'],
            'endpoint_url' => ['nullable', 'url', 'max:512'],
            'credentials' => ['nullable', 'array'],
            'credentials.*' => ['nullable', 'string'],
            'options' => ['nullable', 'array'],
            'options.mode' => ['nullable', 'string', 'in:live,sandbox,test'],
            'options.base_url' => ['nullable', 'url', 'max:512'],
            'options.test_method' => ['nullable', 'string', 'in:get,post,put,patch'],
            'options.test_path' => ['nullable', 'string', 'max:255'],
            'options.send_method' => ['nullable', 'string', 'in:get,post,put,patch'],
            'options.send_path' => ['nullable', 'string', 'max:255'],
            'options.auth_header' => ['nullable', 'string', 'max:64'],
            'options.auth_prefix' => ['nullable', 'string', 'max:32'],
            'options.http_options' => ['nullable', 'array'],
            'options.http_options.timeout' => ['nullable', 'integer', 'min:1', 'max:120'],
            'options.http_options.connect_timeout' => ['nullable', 'integer', 'min:1', 'max:30'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
