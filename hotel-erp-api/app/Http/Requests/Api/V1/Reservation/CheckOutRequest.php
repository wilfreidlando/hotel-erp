<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Reservation;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for check-out.
 *
 * HOTFIX-CHECKLIST Sprint HF1bis CK-T3:
 *   Replaces inline validation.
 */
final class CheckOutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'actual_check_out_time' => ['nullable', 'date'],
            'late_checkout_hours' => ['nullable', 'integer', 'min:0', 'max:48'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'force' => ['nullable', 'boolean'],
        ];
    }
}