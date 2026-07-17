<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Subscription;

use Illuminate\Foundation\Http\FormRequest;

/**
 * FormRequest for PATCH /api/v1/subscription/plans/{id}.
 *
 * All fields optional — only present fields are applied (see
 * {@see UpdatePlanAction}).
 */
final class UpdatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isPlatformAdmin();
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'min:2', 'max:128'],
            'description' => ['nullable', 'string', 'max:1024'],
            'status' => ['nullable', 'string', 'in:active,archived'],
            'billing_period' => ['nullable', 'string', 'in:monthly,yearly'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'included_notifications_per_period' => ['nullable', 'integer', 'min:0'],
            'included_storage_bytes' => ['nullable', 'integer', 'min:0'],
            'included_users' => ['nullable', 'integer', 'min:1'],
            'included_establishments' => ['nullable', 'integer', 'min:1'],
            'overage_policy' => ['nullable', 'string', 'in:block,charge'],
            'overage_unit_price' => ['nullable', 'numeric', 'min:0'],
            'features' => ['nullable', 'array'],
            'features.*' => ['boolean'],
            'trial_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ];
    }
}
