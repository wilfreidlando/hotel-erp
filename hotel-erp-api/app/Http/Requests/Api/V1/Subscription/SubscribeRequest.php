<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Subscription;

use Illuminate\Foundation\Http\FormRequest;

final class SubscribeRequest extends FormRequest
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
            'establishment_id' => ['required', 'string', 'uuid'],
            'plan_id' => ['required', 'string', 'uuid'],
            'start_trial' => ['nullable', 'boolean'],
        ];
    }
}
