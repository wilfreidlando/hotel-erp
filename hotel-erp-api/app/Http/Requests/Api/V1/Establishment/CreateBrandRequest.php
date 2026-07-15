<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Establishment;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for creating a new Brand under a Group.
 *
 * The `group_id` is required (we don't accept an X-Group-Id header
 * for brand creation — brands belong to exactly one group, the
 * caller must say which one).
 */
final class CreateBrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'group_id' => ['required', 'uuid', 'exists:groups,id'],
            'name' => ['required', 'string', 'max:128'],
            'code' => ['nullable', 'string', 'max:32', 'alpha_dash'],
            'description' => ['nullable', 'string', 'max:2000'],
            'charter' => ['nullable', 'array'],
            'charter.logo_url' => ['nullable', 'string', 'url', 'max:512'],
            'charter.primary_color' => ['nullable', 'string', 'max:9'],
            'charter.secondary_color' => ['nullable', 'string', 'max:9'],
        ];
    }
}
