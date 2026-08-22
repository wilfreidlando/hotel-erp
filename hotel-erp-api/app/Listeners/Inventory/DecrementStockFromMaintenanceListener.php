<?php

declare(strict_types=1);

namespace App\Listeners\Inventory;

use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Actions\RecordStockMovementAction;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Services\StockConsumptionService;
use App\Domain\Maintenance\Events\MaintenanceTicketResolved;
use App\Domain\Maintenance\Models\MaintenanceTicket;
use Illuminate\Support\Facades\Log;

/**
 * ADR-0029 §1 — Decrement stock on maintenance ticket resolve.
 *
 * Chantier 9 — M16-7/M16-13/X2. For each {@see \App\Domain\Maintenance\Models\MaintenanceTicketPart}
 * recorded on the ticket (see {@see \App\Domain\Maintenance\Actions\ResolveMaintenanceTicketAction}),
 * writes a MAINTENANCE_CONSUMPTION movement against the establishment's
 * TECHNIQUE warehouse.
 *
 * NOT queued, deliberately — same reasoning as
 * {@see \App\Listeners\Inventory\DecrementStockFromPosSaleListener}
 * (ADR-0029 §7): must run inline with the resolve transaction so an
 * `InsufficientStockException` rolls back the ticket resolution
 * instead of leaving it resolved with stock silently never
 * decremented.
 */
final class DecrementStockFromMaintenanceListener
{
    public function __construct(
        private readonly RecordStockMovementAction $recordMovement,
        private readonly StockConsumptionService $resolver,
    ) {}

    public function handle(MaintenanceTicketResolved $event): void
    {
        $ticket = MaintenanceTicket::with('parts.stockItem')->find($event->ticket->id);
        if ($ticket === null) {
            return;
        }

        $baseOpId = 'maintenance-ticket-' . $ticket->id;

        foreach ($ticket->parts as $part) {
            $stockItem = $part->stockItem;
            if ($stockItem === null) {
                continue;
            }

            try {
                $warehouse = $this->resolver->resolveTargetWarehouse(
                    establishmentId: $ticket->establishment_id,
                    station: 'TECHNIQUE',
                    stockItem: $stockItem,
                );
            } catch (\App\Domain\Inventory\Exceptions\StockWarehouseNotConfiguredException $e) {
                Log::warning('Stock warehouse not configured for maintenance part', [
                    'ticket_id' => $ticket->id,
                    'part_id' => $part->id,
                    'stock_item_id' => $stockItem->id,
                ]);
                continue;
            }

            $qty = (float) $part->quantity;
            $unitCost = (float) $stockItem->cost_price;

            $this->recordMovement->execute(new RecordStockMovementInput(
                establishment_id: $ticket->establishment_id,
                stock_item_id: $stockItem->id,
                warehouse_id: $warehouse->id,
                type: StockMovementType::MAINTENANCE_CONSUMPTION,
                quantity: (string) -abs($qty),
                unit_cost: (string) $unitCost,
                source_type: 'maintenance_ticket_part',
                source_id: $part->id,
                reason: "Maintenance ticket {$ticket->id}",
                stock_operation_id: "{$baseOpId}-{$part->id}",
                actor_user_id: $event->actorId,
            ));

            $part->update(['unit_cost_snapshot' => $unitCost]);
        }
    }
}
