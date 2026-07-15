<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Subscription;

use Illuminate\Foundation\Http\FormRequest;

final class ChangePlanRequest extends FormRequest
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
            'subscription_id' => ['required', 'string', 'uuid'],
            'new_plan_id' => ['required', 'string', 'uuid', 'different:current_plan_id'],
        ];
    }
}
