<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions\Inputs;

final readonly class SplitPosSaleInput
{
    public function __construct(
        public string $sale_id,
        /** @var array<int, array{line_ids: array<int, string>, target_server_user_id?: string|null, target_table_id?: string|null}> */
        public array $splits,
        public string $reason = 'partial_payment',
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            sale_id: $data['sale_id'],
            splits: $data['splits'],
            reason: $data['reason'] ?? 'partial_payment',
        );
    }
}
