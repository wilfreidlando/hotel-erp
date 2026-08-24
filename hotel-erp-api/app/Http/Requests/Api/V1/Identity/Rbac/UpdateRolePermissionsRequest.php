<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Identity\Rbac;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation pour la mise à jour des permissions d'un rôle
 * personnalisé (D-046, ADR-0037 — composition libre : ajout ET
 * retrait, aux trois périmètres).
 *
 * Au moins l'un de `add`/`remove` doit être non vide.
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
            // Chantier 26 : `add`/`remove` sont des IDs de permission
            // (UUID) — c'est ce que `<RoleComposer>` envoie réellement.
            // `uuid` rend le contrat explicite (défaut trouvé : l'Action
            // filtrait par `slug`, qui ne matche jamais un UUID).
            'add' => ['nullable', 'array', 'max:200'],
            'add.*' => ['string', 'uuid'],
            'remove' => ['nullable', 'array', 'max:50'],
            'remove.*' => ['string', 'uuid'],
        ];
    }

    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->after(function (\Illuminate\Validation\Validator $v): void {
            if ((array) $this->input('add', []) === [] && (array) $this->input('remove', []) === []) {
                $v->errors()->add('add', 'Aucune modification à effectuer (add ou remove requis).');
            }
        });
    }
}
