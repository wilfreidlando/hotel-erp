<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Pos;

use Illuminate\Foundation\Http\FormRequest;

final class ApplyPosAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', 'in:DISCOUNT,COMP,GRATUITY,TIP'],
            'amount' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:255'],
            'line_id' => ['nullable', 'uuid'],
            'requested_by_user_id' => ['nullable', 'uuid'],
        ];
    }
}
