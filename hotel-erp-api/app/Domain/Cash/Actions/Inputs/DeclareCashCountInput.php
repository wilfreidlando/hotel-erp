<?php

declare(strict_types=1);

namespace App\Domain\Cash\Actions\Inputs;

/**
 * Input DTO for {@see \App\Domain\Cash\Actions\DeclareCashCountAction}.
 *
 * `counts` is an array of rows, one per denomination, with the
 * numeric `denomination_value` and the integer `count`. The caissier
 * may declare a subset of denominations — rows not declared are
 * treated as zero-count (no row, no addition).
 */
final class DeclareCashCountInput
{
    public function __construct(
        public readonly string $session_id,
        /** @var array<int, array{denomination_value: float|int, count: int, notes?: ?string}> */
        public readonly array $counts,
    ) {}
}
