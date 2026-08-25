<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Inventory;

use App\Domain\Identity\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Audit M34 Lot K — replaced the role-based `RequiresEstablishmentRole`
 * gate by a permission-based check on `establishment.inventory.move`.
 *
 * Per the project rule (« aucun rôle ne bloque une fonctionnalité,
 * seules les permissions le font »), FormRequests that mutate stock
 * check the catalog permission, not a role slug.
 */
final class RecordStockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $establishmentId = $this->resolveEstablishmentId();
        if ($establishmentId === null) {
            return false;
        }

        return $user->hasPermissionOnEstablishment(
            Permission::ESTABLISHMENT_INVENTORY_MOVE->value,
            $establishmentId,
        );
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

    private function resolveEstablishmentId(): ?string
    {
        $bodyId = $this->input('establishment_id');
        if (is_string($bodyId) && $bodyId !== '') {
            return $bodyId;
        }
        $headerId = $this->header('X-Establishment-Id');
        if (is_string($headerId) && $headerId !== '') {
            return $headerId;
        }
        $tenancy = app(\App\Support\Tenancy\Contracts\TenancyContext::class);
        return $tenancy->currentEstablishmentId();
    }
}