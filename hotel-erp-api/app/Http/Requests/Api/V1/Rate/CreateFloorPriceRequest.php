<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Rate;

use Illuminate\Foundation\Http\FormRequest;

final class CreateFloorPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'room_category_id' => ['required', 'uuid', 'exists:room_categories,id'],
            'rate_period_id' => ['nullable', 'uuid', 'exists:rate_periods,id'],
            'floor_price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
        ];
    }
}
