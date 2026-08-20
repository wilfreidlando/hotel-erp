<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Inventory;

use App\Http\Requests\Concerns\RequiresEstablishmentRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * HOTFIX-CHECKLIST.md#c9 — RBAC enforced (stores_manager + purchasing_manager + director).
 *
 * Stock movements affect the inventory balance, the COGS calculation
 * and the audit trail. Only roles that understand the implications
 * may post movements.
 *
 * Chantier 5, Lot 6 — les trois slugs d'origine (`manager`,
 * `purchasing_agent`, `inventory_clerk`) n'existent dans aucun
 * catalogue `EstablishmentRole` : ce contrôle rejetait **tout**
 * utilisateur, quel que soit son rôle réel — jamais détecté faute de
 * test HTTP (`RecordStockMovementAction` n'était testée qu'en appel
 * direct). Corrigé vers les rôles réels les plus proches de
 * l'intention d'origine, même patron que `PostFolioChargeRequest`
 * (chantier 5, Lot 3).
 */
final class RecordStockMovementRequest extends FormRequest
{
    use RequiresEstablishmentRole;

    public function authorize(): bool
    {
        return $this->authorizeWithRoles([
            'director',
            'stores_manager',
            'purchasing_manager',
        ]);
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['required', 'uuid'],
            'stock_item_id' => ['required', 'uuid'],
            'warehouse_id' => ['required', 'uuid'],
            'type' => ['required', 'in:PURCHASE_RECEIPT,SALE_CONSUMPTION,MINIBAR_CONSUMPTION,MAINTENANCE_CONSUMPTION,ROOM_SERVICE_CONSUMPTION,TRANSFER_OUT,TRANSFER_IN,INVENTORY_ADJUSTMENT,WASTAGE,RETURN_TO_SUPPLIER,OPENING_BALANCE'],
            'quantity' => ['required', 'numeric', 'not_in:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'source_type' => ['nullable', 'string', 'max:32'],
            'source_id' => ['nullable', 'uuid'],
            'reason' => ['nullable', 'string', 'max:255'],
            'stock_operation_id' => ['nullable', 'uuid'],
            'lot_reference' => ['nullable', 'string', 'max:64'],
            'expiry_date' => ['nullable', 'date'],
            // Chantier 5, Lot 6 — id client (mouvement enregistré hors-ligne).
            'id' => ['nullable', 'uuid'],
        ];
    }
}