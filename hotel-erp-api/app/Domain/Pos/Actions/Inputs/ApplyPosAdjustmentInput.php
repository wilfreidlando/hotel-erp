<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions\Inputs;

/**
 * HOTFIX-CHECKLIST Sprint HF1 T4:
 *   Was expecting `sale` (object) and required `authorizing_user_id`.
 *   Controller sends `sale_id` and has no authorizing_user_id field.
 *   Updated to accept the actual keys and make authorizing_user_id
 *   optional (null when COMP/DISCOUNT not manager-approved).
 */
final readonly class ApplyPosAdjustmentInput
{
    public const KIND_DISCOUNT = 'DISCOUNT';
    public const KIND_COMP = 'COMP';
    public const KIND_GRATUITY = 'GRATUITY';
    public const KIND_TIP = 'TIP';

    public const ALLOWED_KINDS = [
        self::KIND_DISCOUNT,
        self::KIND_COMP,
        self::KIND_GRATUITY,
        self::KIND_TIP,
    ];

    public function __construct(
        public string $sale_id,
        public string $kind,
        public float $amount,
        public ?string $reason = null,
        public ?string $authorizing_user_id = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $saleId = $data['sale_id'] ?? null;
        $kind = $data['kind'] ?? null;
        if ($saleId === null || $saleId === '') {
            throw new \InvalidArgumentException('sale_id is required.');
        }
        if ($kind === null || ! in_array($kind, self::ALLOWED_KINDS, true)) {
            throw new \InvalidArgumentException('kind must be one of: '.implode(', ', self::ALLOWED_KINDS));
        }

        return new self(
            sale_id: (string) $saleId,
            kind: (string) $kind,
            amount: (float) ($data['amount'] ?? 0),
            reason: isset($data['reason']) ? (string) $data['reason'] : null,
            authorizing_user_id: isset($data['authorizing_user_id']) ? (string) $data['authorizing_user_id'] : null,
        );
    }
}