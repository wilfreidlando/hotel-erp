<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions\Inputs;

use App\Domain\Pos\Models\PosSale;

/**
 * Input DTO for adding a manager-driven adjustment to a sale.
 *
 * Three kinds:
 *   - DISCOUNT  : promotional / goodwill reduction
 *   - COMP      : 100% off (free) — must carry a manager reason
 *   - GRATUITY  : service charge added by the house
 *
 * Authorization: required manager user id (recorded for audit).
 */
final readonly class ApplyPosAdjustmentInput
{
    public function __construct(
        public string $sale_id,
        public string $kind,
        public float $amount,
        public string $reason,
        public string $authorizing_user_id,
        public string|null $line_id = null,
        public string|null $requested_by_user_id = null,
    ) {}

    public static function fromArray(array $data): self
    {
        /** @var PosSale $sale */
        $sale = $data['sale'];

        return new self(
            sale_id: $sale->id,
            kind: $data['kind'],
            amount: (float) $data['amount'],
            reason: $data['reason'],
            authorizing_user_id: $data['authorizing_user_id'],
            line_id: $data['line_id'] ?? null,
            requested_by_user_id: $data['requested_by_user_id'] ?? null,
        );
    }
}
