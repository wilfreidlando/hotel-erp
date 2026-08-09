<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Http\Requests\Api\V1\Identity\Rbac\GrantPermissionOverrideRequest;

/**
 * ADR-0032 — Input DTO pour `GrantPermissionOverrideAction`.
 *
 * Retire une permission du set effectif d'un user_role précis
 * (D-021 §3 — affinage par retrait). N'EST JAMAIS utilisé pour
 * ajouter une permission au-delà du rôle (règle A6).
 */
final readonly class GrantPermissionOverrideInput
{
    public function __construct(
        public string $user_id,
        public string $user_role_id,
        public string $permission_slug,
        public ?string $reason,
        public string $owner_establishment_id,
        public string $actor_id,
    ) {}

    public static function fromRequest(GrantPermissionOverrideRequest $request): self
    {
        $data = $request->validated();

        return new self(
            user_id: (string) $request->route('userId'),
            user_role_id: (string) $data['user_role_id'],
            permission_slug: (string) $data['permission_slug'],
            reason: $data['reason'] ?? null,
            owner_establishment_id: (string) $request->attributes->get('current_establishment_id'),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
