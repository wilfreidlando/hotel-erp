<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Http\Requests\Api\V1\Identity\Rbac\UpdateRolePermissionsRequest;

/**
 * ADR-0032 — Input DTO pour `UpdateRolePermissionsAction`.
 *
 * D-021 §3 : on peut UNIQUEMENT retirer des permissions. Le client
 * ne peut pas en ajouter au-delà de celles déjà présentes dans le
 * rôle (règle A6 — pas d'implicite).
 */
final readonly class UpdateRolePermissionsInput
{
    public function __construct(
        public string $role_id,
        public string $owner_establishment_id,
        /** @var list<string> */
        public array $remove,
        public string $actor_id,
    ) {}

    public static function fromRequest(UpdateRolePermissionsRequest $request): self
    {
        $data = $request->validated();

        return new self(
            role_id: (string) $request->route('id'),
            owner_establishment_id: (string) $request->attributes->get('current_establishment_id'),
            remove: array_values((array) ($data['remove'] ?? [])),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
