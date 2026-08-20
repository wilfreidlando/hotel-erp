<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Purchasing\Enums\PurchaseOrderStatus;
use App\Domain\Purchasing\Events\PurchaseOrderApproved;
use App\Domain\Purchasing\Exceptions\PurchaseOrderImmutableException;
use App\Domain\Purchasing\Models\PurchaseOrder;
use App\Domain\Support\BaseAction;

final class ApprovePurchaseOrderAction extends BaseAction
{
    public function execute(string $orderId, string $actorUserId): PurchaseOrder
    {
        return $this->transaction(function () use ($orderId, $actorUserId): PurchaseOrder {
            /** @var PurchaseOrder $order */
            $order = PurchaseOrder::findOrFail($orderId);
            if ($order->status !== PurchaseOrderStatus::PENDING_APPROVAL
                && $order->status !== PurchaseOrderStatus::DRAFT) {
                throw new PurchaseOrderImmutableException(
                    $order->status->value,
                    'approve',
                );
            }
            $order->transitionTo(PurchaseOrderStatus::APPROVED);
            $order->update([
                'approved_by' => $actorUserId,
                'approved_at' => now(),
            ]);
            $this->emit(new PurchaseOrderApproved($order, $actorUserId));

            return $order->fresh();
        });
    }
}
