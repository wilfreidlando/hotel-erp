<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Policies;

use App\Domain\Identity\Models\User;
use App\Domain\Inventory\Models\StockInventoryCount;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockWarehouse;

class StockItemPolicy
{
    public function viewAny(User $user, ?string $establishmentId = null): bool
    {
        return true;
    }

    public function view(User $user, StockItem $item): bool
    {
        return $this->hasAnyRoleOn($user, $item->establishment_id, [
            'admin', 'manager', 'stock_manager', 'purchasing', 'kitchen', 'bar', 'housekeeping',
        ]);
    }

    public function create(User $user, string $establishmentId): bool
    {
        return $this->hasAnyRoleOn($user, $establishmentId, [
            'admin', 'manager', 'stock_manager', 'purchasing',
        ]);
    }

    public function update(User $user, StockItem $item): bool
    {
        return $this->create($user, $item->establishment_id);
    }

    public function delete(User $user, StockItem $item): bool
    {
        return $this->create($user, $item->establishment_id);
    }

    public function recordMovement(User $user, string $establishmentId): bool
    {
        // Chantier 5, Lot 6 — `admin`/`manager`/`stock_manager`/
        // `receiver` n'existent dans aucun catalogue `EstablishmentRole` :
        // cette porte rejetait tout utilisateur, quel que soit son
        // rôle réel, empilée avec le même défaut sur
        // `RecordStockMovementRequest`. Corrigé vers les rôles réels
        // les plus proches de l'intention d'origine.
        return $this->hasAnyRoleOn($user, $establishmentId, [
            'administrator', 'director', 'stores_manager',
        ]);
    }

    public function transfer(User $user, string $establishmentId): bool
    {
        return $this->recordMovement($user, $establishmentId);
    }

    public function createInventoryCount(User $user, string $establishmentId): bool
    {
        return $this->hasAnyRoleOn($user, $establishmentId, [
            'admin', 'manager', 'stock_manager', 'receiver',
        ]);
    }

    public function validateInventoryCount(User $user, StockInventoryCount $count): bool
    {
        // Validation = engagement of value → manager or admin only.
        return $count->status === 'AWAITING_VALIDATION'
            && $this->hasAnyRoleOn($user, $count->establishment_id, ['admin', 'manager']);
    }

    public function manageWarehouse(User $user, string $establishmentId): bool
    {
        return $this->hasAnyRoleOn($user, $establishmentId, ['admin', 'manager']);
    }

    /**
     * @param  array<int, string>  $roleSlugs
     */
    private function hasAnyRoleOn(User $user, string $establishmentId, array $roleSlugs): bool
    {
        foreach ($roleSlugs as $slug) {
            if ($user->hasRoleOnEstablishment($slug, $establishmentId)) {
                return true;
            }
        }
        return false;
    }
}
