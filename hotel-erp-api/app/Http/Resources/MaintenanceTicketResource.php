<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Maintenance\Models\MaintenanceTicket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property MaintenanceTicket $resource
 */
final class MaintenanceTicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'room_id' => $this->resource->room_id,
            'establishment_id' => $this->resource->establishment_id,
            'status' => $this->resource->status,
            'priority' => $this->resource->priority,
            // Chantier 16 — Vague 2 (M16-3 / M2-14) : `is_critical`
            // est exposé au front. Sans cette ligne, l'opérateur ne
            // peut pas voir, dans la liste des tickets, lesquels sont
            // critiques (et donc lesquels bloquent actuellement la
            // vente d'une chambre). Le front est aveugle par
            // construction tant que la propriété n'est pas sérialisée.
            'is_critical' => (bool) $this->resource->is_critical,
            'category' => $this->resource->category,
            'title' => $this->resource->title,
            'description' => $this->resource->description,
            'opened_by_user_id' => $this->resource->opened_by_user_id,
            'assigned_to_user_id' => $this->resource->assigned_to_user_id,
            'closed_by_user_id' => $this->resource->closed_by_user_id,
            'opened_at' => $this->resource->opened_at?->toIso8601String(),
            'resolved_at' => $this->resource->resolved_at?->toIso8601String(),
            'closed_at' => $this->resource->closed_at?->toIso8601String(),
            'resolution_note' => $this->resource->resolution_note,
            // Chantier 16 — Vague 2 (audit UI 17 août 2026) :
            // `room_number` est exposé pour permettre à l'UI
            // d'afficher le numéro de chambre (« Chambre 205 ») au
            // lieu de l'UUID technique (`room_id.slice(0, 8)`). Un
            // identifiant interne n'a pas sa place dans l'UI : c'est
            // du jargon, pas du métier hôtelier.
            'room_number' => $this->resource->room?->number,
            'room_building' => $this->resource->room?->building,
            'room_floor' => $this->resource->room?->floor,
        ];
    }
}
