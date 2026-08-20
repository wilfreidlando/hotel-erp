<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Policies;

use App\Domain\Identity\Models\User;
use App\Domain\Purchasing\Models\SupplierInvoice;

class SupplierInvoicePolicy
{
    public function viewAny(User $user, ?string $establishmentId = null): bool
    {
        return true;
    }

    public function view(User $user, SupplierInvoice $invoice): bool
    {
        return $this->hasAnyRoleOn($user, $invoice->establishment_id, [
            'admin', 'manager', 'purchasing', 'accounting',
        ]);
    }

    public function create(User $user, string $establishmentId): bool
    {
        return $this->hasAnyRoleOn($user, $establishmentId, [
            'admin', 'manager', 'purchasing', 'accounting',
        ]);
    }

    public function threeWayMatch(User $user, SupplierInvoice $invoice): bool
    {
        if ($invoice->status !== 'PENDING_MATCH') {
            return false;
        }

        return $this->hasAnyRoleOn($user, $invoice->establishment_id, [
            'admin', 'manager', 'accounting',
        ]);
    }

    public function approve(User $user, SupplierInvoice $invoice): bool
    {
        if (! in_array($invoice->status, ['THREE_WAY_MATCHED', 'TWO_WAY_MATCHED', 'DISPUTED'], true)) {
            return false;
        }

        return $this->hasAnyRoleOn($user, $invoice->establishment_id, [
            'admin', 'manager', 'accounting',
        ]);
    }

    public function dispute(User $user, SupplierInvoice $invoice): bool
    {
        return $this->threeWayMatch($user, $invoice);
    }

    public function pay(User $user, SupplierInvoice $invoice): bool
    {
        if ($invoice->status !== 'APPROVED') {
            return false;
        }

        return $this->hasAnyRoleOn($user, $invoice->establishment_id, [
            'admin', 'manager', 'accounting',
        ]);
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
