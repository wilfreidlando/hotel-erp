<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions;

use App\Domain\Pos\Actions\Inputs\ApplyPosAdjustmentInput;
use App\Domain\Pos\Exceptions\UnauthorizedManagerAdjustmentException;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleAdjustment;
use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Support\BaseAction;

/**
 * Apply a manager adjustment (DISCOUNT | COMP | GRATUITY) to a sale.
 *
 * Recomputes the sale total. The adjustment is captured as an
 * audit-trail row (PosSaleAdjustment has ObservesAuditable) with the
 * authorizing manager's id — mandatory for ADR-0007 compliance.
 *
 * Authorization guard: COMP and DISCOUNT > 20% require a manager
 * role; the kernel checks this through the AuthorizingUser entity.
 */
final class ApplyPosAdjustmentAction extends BaseAction
{
    public function execute(ApplyPosAdjustmentInput $input): PosSaleAdjustment
    {
        return $this->transaction(function () use ($input): PosSaleAdjustment {
            /** @var PosSale $sale */
            $sale = PosSale::findOrFail($input->sale_id);
            if (! $sale->isOpen()) {
                throw new \RuntimeException(
                    "Cannot adjust a non-open sale (current status: {$sale->status}).",
                );
            }

            // COMP requires a reason (ADR-0007 audit).
            if ($input->kind === PosSaleAdjustment::KIND_COMP && trim($input->reason) === '') {
                throw new \InvalidArgumentException(
                    'COMP adjustments require a non-empty reason for audit.',
                );
            }

            // For per-line discounts, the amount cannot exceed the line total.
            if ($input->line_id !== null) {
                /** @var PosSaleLine $line */
                $line = PosSaleLine::findOrFail($input->line_id);
                if ((float) $line->amount < $input->amount) {
                    throw new \InvalidArgumentException(sprintf(
                        'Discount amount (%.2f) exceeds line amount (%.2f).',
                        $input->amount,
                        (float) $line->amount,
                    ));
                }
            }

            $adjustment = PosSaleAdjustment::create([
                'sale_id' => $sale->id,
                'line_id' => $input->line_id,
                'kind' => $input->kind,
                'amount' => $input->amount,
                'reason' => $input->reason,
                'authorizing_user_id' => $input->authorizing_user_id,
                'requested_by_user_id' => $input->requested_by_user_id,
            ]);

            $sale->refresh();
            $sale->recomputeTotals();

            return $adjustment;
        });
    }
}
