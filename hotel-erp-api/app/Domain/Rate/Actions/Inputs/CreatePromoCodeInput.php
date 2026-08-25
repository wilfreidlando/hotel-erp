<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions\Inputs;

use App\Support\Tenancy\Contracts\TenancyContext;

final readonly class CreatePromoCodeInput
{
    public function __construct(
        public string $establishment_id,
        public string $code,
        public string|null $description = null,
        public string $discount_kind = 'PERCENT',
        public string $discount_value = '0',
        public string $currency = 'EUR',
        public int $min_nights = 0,
        public string|null $min_total = null,
        public string|null $valid_from = null,
        public string|null $valid_until = null,
        public int|null $max_uses_per_booking = null,
        public int|null $max_total_uses = null,
        /** @var string[]|null */
        public array|null $room_category_ids = null,
        /** @var string[]|null */
        public array|null $rate_plan_ids = null,
        public bool $is_active = true,
    ) {}

    /**
     * Chantier 28 — M8-É11 : même défaut que `CreateYieldRuleInput` —
     * voir sa note. `establishment_id` n'est plus un champ que le
     * client peut fournir.
     */
    public static function fromArray(array $data): self
    {
        $establishmentId = app(TenancyContext::class)->currentEstablishmentId();
        if ($establishmentId === null) {
            throw new \RuntimeException('CreatePromoCodeInput requires an active TenancyContext establishment_id.');
        }

        return new self(
            establishment_id: $establishmentId,
            code: strtoupper(trim((string) $data['code'])),
            description: $data['description'] ?? null,
            discount_kind: $data['discount_kind'] ?? 'PERCENT',
            discount_value: (string) $data['discount_value'],
            currency: $data['currency'] ?? 'EUR',
            min_nights: (int) ($data['min_nights'] ?? 0),
            min_total: $data['min_total'] ?? null,
            valid_from: $data['valid_from'] ?? null,
            valid_until: $data['valid_until'] ?? null,
            max_uses_per_booking: $data['max_uses_per_booking'] ?? null,
            max_total_uses: $data['max_total_uses'] ?? null,
            room_category_ids: $data['room_category_ids'] ?? null,
            rate_plan_ids: $data['rate_plan_ids'] ?? null,
            is_active: (bool) ($data['is_active'] ?? true),
        );
    }
}
