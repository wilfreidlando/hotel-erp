<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Identity\Rbac;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation pour la mise à jour des permissions d'un rôle
 * (ADR-0032 — affinage par retrait, D-021 §3).
 *
 * N'accepte que `remove` (slugs à retirer). JAMAIS d'ajout.
 */
final class UpdateRolePermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'remove' => ['required', 'array', 'min:1', 'max:50'],
            'remove.*' => ['string', 'max:96'],
        ];
    }
}
