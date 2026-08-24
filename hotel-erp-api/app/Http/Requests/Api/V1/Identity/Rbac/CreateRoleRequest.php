<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Identity\Rbac;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation pour la création d'un rôle custom (ADR-0032).
 *
 * Le contrôleur d'autorisation (verifyCan sur la permission
 * `establishment.role.create`) est appliqué dans le contrôleur.
 */
final class CreateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:64'],
            'description' => ['nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'base_on_slug' => ['nullable', 'string', 'max:96'],
            // D-046 / ADR-0037 — composition libre : ajout ET retrait
            // dès la création, aux trois périmètres. IDs de permission
            // (UUID) — voir CreateCustomRoleAction (Chantier 26).
            'add_permissions' => ['nullable', 'array', 'max:200'],
            'add_permissions.*' => ['string', 'uuid'],
            'remove_permissions' => ['nullable', 'array', 'max:50'],
            'remove_permissions.*' => ['string', 'uuid'],
        ];
    }
}
