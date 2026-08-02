<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Pos;

use Illuminate\Foundation\Http\FormRequest;

/**
 * HOTFIX-CHECKLIST Sprint HF1 T5:
 *   Replaces inline Request on PosController::createTable which was
 *   calling $request->validated() (BadMethodCallException at runtime).
 */
final class CreatePosTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['required', 'uuid'],
            'section' => ['required', 'string', 'max:32'],
            'number' => ['required', 'string', 'max:16'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'floor' => ['nullable', 'integer', 'min:-5', 'max:200'],
            'position_x' => ['nullable', 'numeric'],
            'position_y' => ['nullable', 'numeric'],
            'department_id' => ['nullable', 'uuid', 'exists:departments,id'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}