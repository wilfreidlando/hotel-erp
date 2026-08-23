<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Partner;

use App\Domain\Partner\Enums\CommissionMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdatePartnerContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'rate_plan_id' => ['nullable', 'uuid', 'exists:rate_plans,id'],
            'reference' => ['nullable', 'string', 'max:64'],
            'commission_mode' => ['nullable', 'string', Rule::in(array_column(CommissionMode::cases(), 'value'))],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
