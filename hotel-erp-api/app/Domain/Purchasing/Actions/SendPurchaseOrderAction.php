<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Purchasing\Enums\PurchaseOrderStatus;
use App\Domain\Purchasing\Events\PurchaseOrderSent;
use App\Domain\Purchasing\Exceptions\PurchaseOrderImmutableException;
use App\Domain\Purchasing\Models\PurchaseOrder;
use App\Domain\Support\BaseAction;

final class SendPurchaseOrderAction extends BaseAction
{
    public function execute(string $orderId, string $actorUserId): PurchaseOrder
    {
        return $this->transaction(function () use ($orderId, $actorUserId): PurchaseOrder {
            /** @var PurchaseOrder $order */
            $order = PurchaseOrder::findOrFail($orderId);
            if ($order->status !== PurchaseOrderStatus::APPROVED) {
                throw new PurchaseOrderImmutableException(
                    $order->status->value,
                    'send',
                );
            }
            $order->transitionTo(PurchaseOrderStatus::SENT);
            $order->update(['sent_at' => now()]);
            $this->emit(new PurchaseOrderSent($order, $actorUserId));

            return $order->fresh();
        });
    }
}
