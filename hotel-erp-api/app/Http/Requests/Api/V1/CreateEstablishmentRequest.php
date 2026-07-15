<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the CreateEstablishment payload before the controller
 * hands it to CreateEstablishmentInput::fromRequest.
 *
 * Validation lives here, not in the controller, not in the action.
 * The DTO is built from the validated data, and the action consumes
 * the DTO. The action does not re-validate.
 */
final class CreateEstablishmentRequest extends FormRequest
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
            'country_code' => ['required', 'string', 'size:2'],
            'timezone' => ['required', 'string', 'timezone:all'],
            'currency' => ['required', 'string', 'size:3'],
            'star_rating' => ['nullable', 'integer', 'between:1,5'],
            'category' => ['nullable', 'string', 'in:hotel,residence,resort,motel,auberge,apartment'],
            'brand_id' => ['nullable', 'uuid', 'exists:brands,id'],
            'address' => ['nullable', 'array'],
            'address.street' => ['nullable', 'string', 'max:255'],
            'address.city' => ['nullable', 'string', 'max:128'],
            'address.postal_code' => ['nullable', 'string', 'max:32'],
            'address.country' => ['nullable', 'string', 'size:2'],
            'coordinates' => ['nullable', 'array'],
            'coordinates.lat' => ['nullable', 'numeric', 'between:-90,90'],
            'coordinates.lng' => ['nullable', 'numeric', 'between:-180,180'],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'settings' => ['nullable', 'array'],
        ];
    }
}
