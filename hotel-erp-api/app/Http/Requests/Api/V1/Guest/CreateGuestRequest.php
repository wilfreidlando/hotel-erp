<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Guest;

use Illuminate\Foundation\Http\FormRequest;

final class CreateGuestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:64'],
            'last_name' => ['required', 'string', 'max:64'],
            'email' => ['nullable', 'email', 'max:128'],
            'phone' => ['nullable', 'string', 'max:32'],
            'nationality' => ['nullable', 'string', 'size:3'],
            'language' => ['nullable', 'string', 'size:2'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'vip_status' => ['nullable', 'in:SILVER,GOLD,PLATINUM'],
            'marketing_consent' => ['nullable', 'boolean'],
            'data_processing_consent' => ['nullable', 'boolean'],
        ];
    }
}
