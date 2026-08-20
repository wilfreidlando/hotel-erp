<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Policies;

use App\Domain\Identity\Models\User;
use App\Domain\Purchasing\Models\PurchaseOrder;

/**
 * Authorization rules for purchase orders.
 *
 * V1: permissions are role-based via the Module 4 RBAC system
 * (User.userRoles → Role.slug). We keep the model here so future
 * ABAC rules (per-amount, per-supplier, per-department) can be
 * added without touching the controllers.
 */
class PurchaseOrderPolicy
{
    public function viewAny(User $user, ?string $establishmentId = null): bool
    {
        return true; // Any authenticated staff with tenant access.
    }

    public function view(User $user, PurchaseOrder $order): bool
    {
        return $this->hasAnyRoleOn($user, $order->establishment_id, [
            'admin', 'manager', 'purchasing', 'econome', 'accounting', 'kitchen', 'bar',
        ]);
    }

    public function create(User $user, string $establishmentId): bool
    {
        return $this->hasAnyRoleOn($user, $establishmentId, [
            'admin', 'manager', 'purchasing', 'econome',
        ]);
    }

    public function update(User $user, PurchaseOrder $order): bool
    {
        if (! $this->hasAnyRoleOn($user, $order->establishment_id, ['admin', 'manager', 'purchasing'])) {
            return false;
        }

        return in_array($order->status, ['DRAFT', 'PENDING_APPROVAL'], true);
    }

    public function approve(User $user, PurchaseOrder $order): bool
    {
        if (! $this->hasAnyRoleOn($user, $order->establishment_id, ['admin', 'manager'])) {
            return false;
        }

        return in_array($order->status, ['DRAFT', 'PENDING_APPROVAL'], true);
    }

    public function send(User $user, PurchaseOrder $order): bool
    {
        return $this->approve($user, $order) && $order->status === 'APPROVED';
    }

    public function cancel(User $user, PurchaseOrder $order): bool
    {
        if (! $this->hasAnyRoleOn($user, $order->establishment_id, ['admin', 'manager'])) {
            return false;
        }

        return ! in_array($order->status, ['CLOSED', 'CANCELLED'], true);
    }

    public function receive(User $user, PurchaseOrder $order): bool
    {
        return $this->hasAnyRoleOn($user, $order->establishment_id, [
            'admin', 'manager', 'purchasing', 'receiver',
        ]);
    }

    /**
     * Does the user hold at least one of the given role slugs on
     * the given establishment?
     *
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
