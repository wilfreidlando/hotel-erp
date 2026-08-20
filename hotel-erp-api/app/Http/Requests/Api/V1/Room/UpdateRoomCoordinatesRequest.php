<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Room;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation des coordonnées de plan d'étage pour la chambre.
 * Champs limités au strict nécessaire pour M2-19.
 */
final class UpdateRoomCoordinatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'building' => ['nullable', 'string', 'max:64'],
            'wing' => ['nullable', 'string', 'max:64'],
            'floor' => ['nullable', 'integer', 'min:-5', 'max:200'],
            'floor_plan_x' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'floor_plan_y' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'floor_plan_rotation' => ['nullable', 'string', 'in:0,90,180,270'],
        ];
    }
}