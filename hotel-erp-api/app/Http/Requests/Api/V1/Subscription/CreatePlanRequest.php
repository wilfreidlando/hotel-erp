<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Subscription;

use Illuminate\Foundation\Http\FormRequest;

final class CreatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isPlatformAdmin();
    }

    /**
     * @return array<string, string|array<string>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'min:2', 'max:32', 'regex:/^[a-z0-9_-]+$/'],
            'name' => ['required', 'string', 'min:2', 'max:128'],
            'description' => ['nullable', 'string', 'max:1024'],
            'billing_period' => ['required', 'string', 'in:monthly,yearly'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'included_notifications_per_period' => ['nullable', 'integer', 'min:0'],
            'included_storage_bytes' => ['nullable', 'integer', 'min:0'],
            'included_users' => ['nullable', 'integer', 'min:1'],
            'included_establishments' => ['nullable', 'integer', 'min:1'],
            'overage_policy' => ['required', 'string', 'in:block,charge'],
            'overage_unit_price' => ['nullable', 'numeric', 'min:0'],
            'features' => ['nullable', 'array'],
            'features.*' => ['boolean'],
            'trial_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ];
    }
}
