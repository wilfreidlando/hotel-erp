<?php

declare(strict_types=1);

namespace App\Domain\Partner\Actions\Inputs;

use App\Domain\Partner\Enums\PartnerType;
use App\Http\Requests\Api\V1\Partner\UpdatePartnerRequest;

final readonly class UpdatePartnerInput
{
    public function __construct(
        public ?PartnerType $type,
        public ?string $name,
        public ?string $legal_name,
        public ?string $tax_id,
        public ?string $contact_name,
        public ?string $email,
        public ?string $phone,
        public ?string $address,
        public ?bool $is_active,
        public ?string $actor_id,
    ) {}

    public static function fromRequest(UpdatePartnerRequest $request): self
    {
        $type = $request->validated('type');

        return new self(
            type: $type !== null ? PartnerType::from((string) $type) : null,
            name: $request->validated('name'),
            legal_name: $request->validated('legal_name'),
            tax_id: $request->validated('tax_id'),
            contact_name: $request->validated('contact_name'),
            email: $request->validated('email'),
            phone: $request->validated('phone'),
            address: $request->validated('address'),
            is_active: $request->has('is_active') ? (bool) $request->validated('is_active') : null,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
