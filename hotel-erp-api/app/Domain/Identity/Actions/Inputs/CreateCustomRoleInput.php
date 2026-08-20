<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Http\Requests\Api\V1\Identity\Rbac\CreateRoleRequest;

/**
 * ADR-0032 — Input DTO pour `CreateCustomRoleAction`.
 *
 * Le slug du rôle est généré par l'action (il n'a pas besoin
 * d'être dans l'enum — c'est un rôle custom). Le client fournit
 * un nom et éventuellement :
 *   - `base_on` : slug d'un rôle catalogue existant dont on hérite
 *     des permissions (modèle : on copie).
 *   - `add_permissions` : slugs à ajouter dès la création (D-046,
 *     ADR-0037 — composition libre).
 *   - `remove_permissions` : slugs à retirer dès la création.
 *
 * Le périmètre est déduit de `owner_group_id`/`owner_establishment_id` :
 * groupe si `owner_group_id` est renseigné, établissement si
 * `owner_establishment_id` l'est, **plateforme si aucun des deux**
 * (ADR-0037 — la plateforme est un périmètre global, sans owner).
 */
final readonly class CreateCustomRoleInput
{
    public function __construct(
        public string $name,
        public ?string $description,
        public ?int $priority,
        public ?string $base_on_slug,
        /** @var list<string> */
        public array $add_permissions,
        /** @var list<string> */
        public array $remove_permissions,
        public ?string $owner_establishment_id,
        public ?string $owner_group_id,
        public string $actor_id,
    ) {}

    public static function fromRequest(CreateRoleRequest $request): self
    {
        $data = $request->validated();

        return new self(
            name: (string) $data['name'],
            description: $data['description'] ?? null,
            priority: isset($data['priority']) ? (int) $data['priority'] : null,
            base_on_slug: $data['base_on_slug'] ?? null,
            add_permissions: array_values((array) ($data['add_permissions'] ?? [])),
            remove_permissions: array_values((array) ($data['remove_permissions'] ?? [])),
            owner_establishment_id: $request->attributes->get('current_establishment_id'),
            owner_group_id: $request->attributes->get('current_group_id'),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
