<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions\Inputs;

use App\Support\Tenancy\Contracts\TenancyContext;

/**
 * Chantier 28 — M8-5/M8-É3/D-077 : prix plancher, par catégorie et
 * par plage tarifaire (`rate_period_id` nullable — vaut pour toute
 * l'année quand absent).
 */
final readonly class CreateFloorPriceInput
{
    public function __construct(
        public string $establishment_id,
        public string $room_category_id,
        public ?string $rate_period_id,
        public string $floor_price,
        public string $currency,
    ) {}

    public static function fromArray(array $data): self
    {
        $establishmentId = app(TenancyContext::class)->currentEstablishmentId();
        if ($establishmentId === null) {
            throw new \RuntimeException('CreateFloorPriceInput requires an active TenancyContext establishment_id.');
        }

        return new self(
            establishment_id: $establishmentId,
            room_category_id: (string) $data['room_category_id'],
            rate_period_id: $data['rate_period_id'] ?? null,
            floor_price: (string) $data['floor_price'],
            currency: strtoupper((string) $data['currency']),
        );
    }
}
