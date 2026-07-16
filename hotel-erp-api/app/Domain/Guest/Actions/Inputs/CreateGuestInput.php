<?php

declare(strict_types=1);

namespace App\Domain\Guest\Actions\Inputs;

final readonly class CreateGuestInput
{
    public function __construct(
        public string $first_name,
        public string $last_name,
        public string|null $email = null,
        public string|null $phone = null,
        public string|null $nationality = null,
        public string|null $language = null,
        public string|null $birth_date = null,
        public string|null $vip_status = null,
        public bool $marketing_consent = false,
        public bool $data_processing_consent = true,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            first_name: trim((string) $data['first_name']),
            last_name: trim((string) $data['last_name']),
            email: $data['email'] ?? null,
            phone: $data['phone'] ?? null,
            nationality: $data['nationality'] ?? null,
            language: $data['language'] ?? null,
            birth_date: $data['birth_date'] ?? null,
            vip_status: $data['vip_status'] ?? null,
            marketing_consent: (bool) ($data['marketing_consent'] ?? false),
            data_processing_consent: (bool) ($data['data_processing_consent'] ?? true),
        );
    }
}
