<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions\Inputs;

use App\Domain\Establishment\Models\Establishment;

final readonly class CreateYieldRuleInput
{
    public function __construct(
        public string $establishment_id,
        public string $name,
        public string $condition_kind,
        public string $condition_threshold,
        public string $adjustment_kind,
        public string $adjustment_value,
        /** @var string[]|null */
        public array|null $room_category_ids = null,
        public int $priority = 100,
        public bool $is_active = true,
    ) {}

    public static function fromArray(array $data): self
    {
        /** @var Establishment $est */
        $est = $data['establishment'];

        return new self(
            establishment_id: $est->id,
            name: (string) $data['name'],
            condition_kind: (string) $data['condition_kind'],
            condition_threshold: (string) $data['condition_threshold'],
            adjustment_kind: (string) $data['adjustment_kind'],
            adjustment_value: (string) $data['adjustment_value'],
            room_category_ids: $data['room_category_ids'] ?? null,
            priority: (int) ($data['priority'] ?? 100),
            is_active: (bool) ($data['is_active'] ?? true),
        );
    }
}
