<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions\Inputs;

use App\Domain\Identity\Enums\VendorRole;
use App\Http\Requests\Api\V1\Platform\UpdateVendorStaffRequest;

final readonly class UpdateVendorStaffInput
{
    public function __construct(
        public string $user_id,
        public VendorRole $vendor_role,
        public ?string $name,
        public ?string $locale,
        public string $actor_id,
    ) {}

    public static function fromRequest(UpdateVendorStaffRequest $request, string $userId): self
    {
        $data = $request->validated();
        return new self(
            user_id: $userId,
            vendor_role: VendorRole::from((string) $data['vendor_role']),
            name: $data['name'] ?? null,
            locale: $data['locale'] ?? null,
            actor_id: (string) $request->user()->getAuthIdentifier(),
        );
    }
}
