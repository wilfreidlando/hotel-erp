<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Policies;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\User;
use App\Domain\Inventory\Enums\InventoryCountStatus;
use App\Domain\Inventory\Models\StockInventoryCount;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockWarehouse;
use Illuminate\Support\Facades\Log;

/**
 * Permissions-only policy for the inventory module.
 *
 * Audit M34 Lot K — the original implementation listed concrete
 * role slugs (`admin`, `manager`, `stock_manager`, ...). Roles are a
 * coarse aggregation of permissions; per the project rule
 * (« aucun rôle ne bloque une fonctionnalité, seules les permissions
 * le font »), policies must check permissions, never role slugs.
 *
 * The four inventory permissions are seeded in the catalog
 * (cf. `Permission::ESTABLISHMENT_INVENTORY_*`):
 *   - `establishment.inventory.read`     — consultation
 *   - `establishment.inventory.move`     — enregistrer un mouvement
 *   - `establishment.inventory.transfer` — transférer entre magasins
 *   - `establishment.inventory.count`    — faire un inventaire
 *
 * Role slugs stay out of the policy: a customised role whose catalog
 * grants exactly one of these permissions is enough to access the
 * matching subset of actions.
 */
class StockItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user !== null && $user->hasPermissionOnEstablishment(
            Permission::ESTABLISHMENT_INVENTORY_READ->value,
            $user->establishmentId() ?? '',
        );
    }

    public function view(User $user, StockItem $item): bool
    {
        return $this->hasPerm(
            $user,
            $item->establishment_id,
            Permission::ESTABLISHMENT_INVENTORY_READ,
        );
    }

    public function create(User $user, string $establishmentId): bool
    {
        return $this->hasPerm(
            $user,
            $establishmentId,
            Permission::ESTABLISHMENT_INVENTORY_MOVE,
        );
    }

    public function update(User $user, StockItem $item): bool
    {
        return $this->create($user, $item->establishment_id);
    }

    public function delete(User $user, StockItem|string $itemOrEstablishmentId): bool
    {
        // Archive / restore / delete all share the same surface — the
        // operator who can create a movement can also retire an
        // item (or category, for which the same permission applies)
        // from the catalogue.
        $establishmentId = $itemOrEstablishmentId instanceof StockItem
            ? $itemOrEstablishmentId->establishment_id
            : $itemOrEstablishmentId;
        return $this->hasPerm(
            $user,
            $establishmentId,
            Permission::ESTABLISHMENT_INVENTORY_MOVE,
        );
    }

    public function recordMovement(User $user, string $establishmentId): bool
    {
        return $this->hasPerm(
            $user,
            $establishmentId,
            Permission::ESTABLISHMENT_INVENTORY_MOVE,
        );
    }

    public function transfer(User $user, string $establishmentId): bool
    {
        return $this->hasPerm(
            $user,
            $establishmentId,
            Permission::ESTABLISHMENT_INVENTORY_TRANSFER,
        );
    }

    public function createInventoryCount(User $user, string $establishmentId): bool
    {
        return $this->hasPerm(
            $user,
            $establishmentId,
            Permission::ESTABLISHMENT_INVENTORY_COUNT,
        );
    }

    public function validateInventoryCount(User $user, StockInventoryCount $count): bool
    {
        // Validation is the most sensitive action (engages value).
        // It uses the same permission as starting the count, the
        // granularity being controlled by override rules if needed.
        return $count->status === InventoryCountStatus::AWAITING_VALIDATION
            && $this->hasPerm(
                $user,
                $count->establishment_id,
                Permission::ESTABLISHMENT_INVENTORY_COUNT,
            );
    }

    public function manageWarehouse(User $user, string $establishmentId): bool
    {
        // Creating / updating a warehouse is a meta action on the
        // inventory surface — same permission as starting a count.
        return $this->hasPerm(
            $user,
            $establishmentId,
            Permission::ESTABLISHMENT_INVENTORY_COUNT,
        );
    }

    private function hasPerm(
        User $user,
        string $establishmentId,
        Permission $permission,
    ): bool {
        if ($user === null || $establishmentId === '') {
            return false;
        }
        return $user->hasPermissionOnEstablishment(
            $permission->value,
            $establishmentId,
        );
    }
}