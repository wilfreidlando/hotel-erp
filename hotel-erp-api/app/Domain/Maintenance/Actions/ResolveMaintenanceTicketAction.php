<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Actions;

use App\Domain\Maintenance\Events\MaintenanceTicketResolved;
use App\Domain\Maintenance\Exceptions\InvalidMaintenanceTicketTransitionException;
use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Domain\Maintenance\Models\MaintenanceTicketPart;
use App\Domain\Maintenance\Models\MaintenanceTicketStatus;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use RuntimeException;

/**
 * Vol.1 §Module 16 -- Mark a maintenance ticket as RESOLVED.
 *
 * Side-effect: emits {@see MaintenanceTicketResolved}. Permitted from
 * IN_PROGRESS (per {@see MaintenanceTicketStatus::canTransitionTo()}).
 * `resolved_at` is stamped automatically.
 *
 * The room stays BLOCKED -- the {@see CloseMaintenanceTicketAction}
 * is the one that unblocks the room once the operator is satisfied
 * with the fix.
 *
 * Chantier 9 -- M16-7/M16-13 : `$partsUsed` (facultatif, liste de
 * `['stock_item_id' => ..., 'quantity' => ...]`) enregistre les pièces
 * détachées consommées. Chaque entrée devient un fait
 * {@see MaintenanceTicketPart}, jamais un solde réécrit -- puis
 * `MaintenanceTicketResolved` déclenche le décrément de stock
 * correspondant (ADR-0029, {@see \App\Listeners\Inventory\DecrementStockFromMaintenanceListener}).
 * Une entrée sans `stock_item_id` ou avec une quantité non positive
 * est silencieusement ignorée -- même tolérance que le reste de cette
 * action face à une entrée malformée.
 */
final class ResolveMaintenanceTicketAction extends BaseAction
{
    public function execute(
        MaintenanceTicket $ticket,
        string $actorId,
        ?string $resolutionNote = null,
        array $partsUsed = [],
    ): MaintenanceTicket {
        return $this->transaction(function () use ($ticket, $actorId, $resolutionNote, $partsUsed): MaintenanceTicket {
            $current = $ticket->statusEnum();

            // Chantier 5, Lot 5 — rejeu idempotent (voir
            // StartMaintenanceTicketAction pour le raisonnement complet).
            if ($current === MaintenanceTicketStatus::RESOLVED) {
                return $ticket;
            }

            if (! $current->canTransitionTo(MaintenanceTicketStatus::RESOLVED)) {
                throw new InvalidMaintenanceTicketTransitionException(
                    "Cannot resolve ticket in status '{$current->value}'."
                );
            }

            $ticket->update([
                'status' => MaintenanceTicketStatus::RESOLVED->value,
                'resolved_at' => now(),
                'resolution_note' => $resolutionNote,
            ]);

            foreach ($partsUsed as $part) {
                $stockItemId = is_array($part) ? ($part['stock_item_id'] ?? null) : null;
                $quantity = is_array($part) ? ($part['quantity'] ?? null) : null;
                if (! is_string($stockItemId) || $stockItemId === '' || ! is_numeric($quantity) || (float) $quantity <= 0) {
                    continue;
                }
                MaintenanceTicketPart::create([
                    'id' => UuidV7::generate(),
                    'establishment_id' => $ticket->establishment_id,
                    'maintenance_ticket_id' => $ticket->id,
                    'stock_item_id' => $stockItemId,
                    'quantity' => (string) $quantity,
                ]);
            }

            $this->emit(new MaintenanceTicketResolved(
                ticket: $ticket->fresh(),
                actorId: $actorId,
            ));

            return $ticket->fresh();
        }) ?? throw new RuntimeException('Failed to resolve maintenance ticket.');
    }
}
