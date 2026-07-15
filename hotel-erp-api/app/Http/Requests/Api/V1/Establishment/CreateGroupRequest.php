<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Establishment;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for creating a new Group.
 *
 * Groups are created at platform-admin level. The DTO captures the
 * `actor_id` for audit purposes.
 */
final class CreateGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:128'],
            'legal_name' => ['nullable', 'string', 'max:128'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'settings' => ['nullable', 'array'],
        ];
    }
}
