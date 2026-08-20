<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Domain\Identity\Enums\RoleScope;
use App\Http\Requests\Api\V1\Identity\Rbac\UpdateRolePermissionsRequest;

/**
 * ADR-0032 + ADR-0037 — Input DTO pour `UpdateRolePermissionsAction`.
 *
 * D-046 : composition libre — ajout ET retrait de permissions,
 * aux trois périmètres. Le scope est déduit du contexte de requête
 * (groupe si `current_group_id` est présent, établissement si
 * `current_establishment_id` l'est, plateforme sinon).
 */
final readonly class UpdateRolePermissionsInput
{
    public function __construct(
        public string $role_id,
        public RoleScope $scope,
        public ?string $owner_id,
        /** @var list<string> */
        public array $add,
        /** @var list<string> */
        public array $remove,
        public string $actor_id,
    ) {}

    public static function fromRequest(UpdateRolePermissionsRequest $request): self
    {
        $data = $request->validated();

        $groupId = $request->attributes->get('current_group_id');
        $establishmentId = $request->attributes->get('current_establishment_id');
        $scope = match (true) {
            $groupId !== null => RoleScope::GROUP,
            $establishmentId !== null => RoleScope::ESTABLISHMENT,
            default => RoleScope::PLATFORM,
        };
        $ownerId = match ($scope) {
            RoleScope::GROUP => (string) $groupId,
            RoleScope::ESTABLISHMENT => (string) $establishmentId,
            RoleScope::PLATFORM => null,
        };

        return new self(
            role_id: (string) $request->route('id'),
            scope: $scope,
            owner_id: $ownerId,
            add: array_values((array) ($data['add'] ?? [])),
            remove: array_values((array) ($data['remove'] ?? [])),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
