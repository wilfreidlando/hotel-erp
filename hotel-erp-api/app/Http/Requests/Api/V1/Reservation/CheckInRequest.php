<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Reservation;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for check-in.
 *
 * HOTFIX-CHECKLIST Sprint HF1bis CK-T3:
 *   Replaces the inline `$request->validate(...)` previously embedded
 *   in CheckInOutController. Aligns with the project convention
 *   (FormRequest → DTO → Action → Resource).
 */
final class CheckInRequest extends FormRequest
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
            'room_id' => ['required', 'uuid', 'exists:rooms,id'],
            'expected_check_out_time' => ['nullable', 'date', 'after:now'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}