<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Purchasing\Actions\Inputs\CreatePurchaseRequestInput;
use App\Domain\Purchasing\Enums\PurchaseRequestStatus;
use App\Domain\Purchasing\Events\PurchaseRequestSubmitted;
use App\Domain\Purchasing\Models\PurchaseRequest;
use App\Domain\Purchasing\Models\PurchaseRequestLine;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use App\Support\Sequences\DocumentSequence;
use RuntimeException;

final class CreatePurchaseRequestAction extends BaseAction
{
    public function execute(CreatePurchaseRequestInput $input, string $actorUserId): PurchaseRequest
    {
        return $this->transaction(function () use ($input, $actorUserId): PurchaseRequest {
            if (empty($input->lines)) {
                throw new RuntimeException('Purchase request must have at least one line.');
            }

            $number = DocumentSequence::next(
                'purchase_request',
                $input->establishment_id,
                'PR-' . now()->format('Ymd') . '-',
                now()->format('Ymd'),
            );

            $request = PurchaseRequest::create([
                'id' => UuidV7::generate(),
                'establishment_id' => $input->establishment_id,
                'number' => $number,
                'department_id' => $input->department_id,
                'status' => PurchaseRequestStatus::PENDING_APPROVAL->value,
                'requested_by' => $actorUserId,
                'currency' => $input->currency,
                'justification' => $input->justification,
                'due_date' => $input->due_date,
                'total_estimated' => 0,
            ]);

            $totalEstimated = 0.0;
            foreach ($input->lines as $line) {
                $qty = (float) $line['quantity'];
                $unit = (float) ($line['estimated_unit_cost'] ?? 0);
                $lineTotal = round($qty * $unit, 2);
                $totalEstimated += $lineTotal;

                PurchaseRequestLine::create([
                    'id' => UuidV7::generate(),
                    'request_id' => $request->id,
                    'stock_item_id' => $line['stock_item_id'] ?? null,
                    'description' => $line['description'],
                    'quantity' => $qty,
                    'unit' => $line['unit'] ?? 'UNIT',
                    'estimated_unit_cost' => $unit,
                    'estimated_total' => $lineTotal,
                    'preferred_supplier_id' => $line['preferred_supplier_id'] ?? null,
                    'notes' => $line['notes'] ?? null,
                ]);
            }

            $request->update(['total_estimated' => round($totalEstimated, 2)]);

            $this->emit(new PurchaseRequestSubmitted($request, $actorUserId));

            return $request->fresh('lines');
        });
    }
}
