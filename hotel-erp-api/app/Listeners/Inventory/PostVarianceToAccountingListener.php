<?php

declare(strict_types=1);

namespace App\Listeners\Inventory;

use App\Domain\Inventory\Events\InventoryCountValidated;
use App\Domain\Purchasing\Services\Accounting\PostVarianceToAccountingService;
use App\Support\Lamport\LamportClock;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Audit M34 Lot J — push inventory variance to M32 (Accounting).
 *
 * The accounting engine is a bounded context (ADR-0028): we don't
 * write directly into the journal from here. Instead, we publish a
 * domain event (`InventoryCountValidated`) that the accounting
 * service consumes through its public API.
 *
 * M34-15: the variance total (in XAF) becomes a stock-variance journal
 * entry, with one line per inventory count, debited to "Variations
 * d'inventaire" (6xxx) and credited to "Stock" (3xxx).
 *
 * Inline (not queued) by design — the M34 spec assumes the journal
 * entry lands in the same transaction as the inventory validation
 * (ADR-0029 §1). The accounting service is idempotent on
 * `(source_type, source_id)`, so retries are safe.
 */
final class PostVarianceToAccountingListener
{
    public function __construct(
        private readonly PostVarianceToAccountingService $service,
    ) {}

    public function handle(InventoryCountValidated $event): void
    {
        $amount = (float) $event->totalVarianceCost;
        if (abs($amount) < 0.005) {
            return; // No variance — nothing to post.
        }

        try {
            $this->service->postInventoryVariance(
                establishmentId: $event->inventoryCount->establishment_id,
                sourceType: 'inventory_count',
                sourceId: $event->inventoryCount->id,
                amount: $amount,
                currency: 'XAF',
                postedAt: $event->inventoryCount->validated_at,
                actorUserId: $event->actorUserId,
                reference: $event->inventoryCount->reference,
            );
        } catch (\Throwable $e) {
            // Never fail the inventory validation because the
            // accounting post failed. The accounting service has a
            // back-fill job that picks up unposted variances — the
            // failure is logged for ops to follow up.
            Log::error('Failed to post inventory variance to accounting', [
                'inventory_count_id' => $event->inventoryCount->id,
                'amount' => $amount,
                'error' => $e->getMessage(),
            ]);
        }
    }
}