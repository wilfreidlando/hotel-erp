<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Establishment;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for updating an existing Establishment.
 *
 * Mirrors CreateEstablishmentRequest but every rule is `sometimes`
 * (only applied when the field is present in the request). The DTO
 * (`UpdateEstablishmentInput`) is responsible for merging with the
 * existing model.
 */
final class UpdateEstablishmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:128'],
            'legal_name' => ['sometimes', 'nullable', 'string', 'max:128'],
            'tax_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'country_code' => ['sometimes', 'string', 'size:2'],
            'timezone' => ['sometimes', 'string', 'timezone:all'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'star_rating' => ['sometimes', 'nullable', 'integer', 'between:1,5'],
            'category' => ['sometimes', 'nullable', 'string', 'in:hotel,residence,resort,motel,auberge,apartment'],
            'brand_id' => ['sometimes', 'nullable', 'uuid', 'exists:brands,id'],
            'address' => ['sometimes', 'nullable', 'array'],
            'address.street' => ['sometimes', 'nullable', 'string', 'max:255'],
            'address.city' => ['sometimes', 'nullable', 'string', 'max:128'],
            'address.postal_code' => ['sometimes', 'nullable', 'string', 'max:32'],
            'address.country' => ['sometimes', 'nullable', 'string', 'size:2'],
            'coordinates' => ['sometimes', 'nullable', 'array'],
            'coordinates.lat' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'coordinates.lng' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'check_in_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'check_out_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'settings' => ['sometimes', 'nullable', 'array'],
            'status' => ['sometimes', 'string', 'in:draft,active,paused,archived'],
        ];
    }
}
