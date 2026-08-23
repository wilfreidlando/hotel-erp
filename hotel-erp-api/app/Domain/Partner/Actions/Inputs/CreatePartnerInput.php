<?php

declare(strict_types=1);

namespace App\Domain\Partner\Actions\Inputs;

use App\Domain\Partner\Enums\PartnerType;
use App\Http\Requests\Api\V1\Partner\CreatePartnerRequest;

final readonly class CreatePartnerInput
{
    public function __construct(
        public PartnerType $type,
        public string $name,
        public ?string $legal_name,
        public ?string $tax_id,
        public ?string $contact_name,
        public ?string $email,
        public ?string $phone,
        public ?string $address,
        public bool $is_active,
        public ?string $actor_id,
    ) {}

    public static function fromRequest(CreatePartnerRequest $request): self
    {
        return new self(
            type: PartnerType::from((string) $request->validated('type')),
            name: (string) $request->validated('name'),
            legal_name: $request->validated('legal_name'),
            tax_id: $request->validated('tax_id'),
            contact_name: $request->validated('contact_name'),
            email: $request->validated('email'),
            phone: $request->validated('phone'),
            address: $request->validated('address'),
            is_active: (bool) $request->validated('is_active', true),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
