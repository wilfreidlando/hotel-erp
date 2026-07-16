<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Services;

use Illuminate\Foundation\Http\FormRequest;

final class CreateSpaBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['required', 'uuid'],
            'service_id' => ['required', 'uuid'],
            'practitioner_id' => ['required', 'uuid'],
            'resource_id' => ['nullable', 'uuid'],
            'guest_id' => ['required', 'uuid'],
            'guest_name' => ['nullable', 'string', 'max:128'],
            'scheduled_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
