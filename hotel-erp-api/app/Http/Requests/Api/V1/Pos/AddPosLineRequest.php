<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Pos;

use Illuminate\Foundation\Http\FormRequest;

final class AddPosLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'item_id' => ['required', 'uuid'],
            'quantity' => ['nullable', 'numeric', 'min:0.01'],
            'modifiers' => ['nullable', 'array'],
            'modifiers.*' => ['string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
