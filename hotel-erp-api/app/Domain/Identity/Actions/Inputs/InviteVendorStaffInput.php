<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Domain\Identity\Enums\VendorRole;
use App\Http\Requests\Api\V1\Platform\InviteVendorStaffRequest;

final readonly class InviteVendorStaffInput
{
    public function __construct(
        public string $email,
        public string $name,
        public string $password,
        public VendorRole $vendor_role,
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
            vendor_role: VendorRole::from((string) $data['vendor_role']),
            locale: $data['locale'] ?? null,
            actor_id: (string) $request->user()->getAuthIdentifier(),
        );
    }
}
