<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Purchasing\Enums\PurchaseRequestStatus;
use App\Domain\Purchasing\Events\PurchaseRequestApproved;
use App\Domain\Purchasing\Models\PurchaseRequest;
use App\Domain\Support\BaseAction;

final class ApprovePurchaseRequestAction extends BaseAction
{
    public function execute(string $requestId, string $actorUserId): PurchaseRequest
    {
        return $this->transaction(function () use ($requestId, $actorUserId): PurchaseRequest {
            /** @var PurchaseRequest $request */
            $request = PurchaseRequest::findOrFail($requestId);
            if ($request->status !== PurchaseRequestStatus::PENDING_APPROVAL) {
                throw new \RuntimeException(
                    "Cannot approve request in status {$request->status->value}.",
                );
            }
            $request->transitionTo(PurchaseRequestStatus::APPROVED);
            $request->update([
                'approved_by' => $actorUserId,
                'approved_at' => now(),
            ]);
            $this->emit(new PurchaseRequestApproved($request, $actorUserId));

            return $request->fresh();
        });
    }
}
