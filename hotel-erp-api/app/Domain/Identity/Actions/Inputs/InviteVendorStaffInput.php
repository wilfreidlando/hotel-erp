<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Domain\Identity\Enums\VendorRole;
use App\Http\Requests\Api\V1\Platform\InviteVendorStaffRequest;

/**
 * SA-É13 : porte soit un rôle catalogue (`vendor_role`), soit un rôle
 * personnalisé plateforme (`custom_role_id`) — jamais les deux, la
 * requête l'interdit déjà (`prohibits`). `VendorStaffAction` résout
 * lequel des deux appliquer.
 */
final readonly class InviteVendorStaffInput
{
    public function __construct(
        public string $email,
        public string $name,
        public string $password,
        public ?VendorRole $vendor_role,
        public ?string $custom_role_id,
        public ?string $locale,
        public string $actor_id,
    ) {}

    public static function fromRequest(InviteVendorStaffRequest $request): self
    {
        $data = $request->validated();
        return new self(
            email: strtolower(trim((string) $data['email'])),
            name: trim((string) $data['name']),
            password: (string) $data['password'],
            vendor_role: isset($data['vendor_role']) ? VendorRole::from((string) $data['vendor_role']) : null,
            custom_role_id: $data['role_id'] ?? null,
            locale: $data['locale'] ?? null,
            actor_id: (string) $request->user()->getAuthIdentifier(),
        );
    }
}
