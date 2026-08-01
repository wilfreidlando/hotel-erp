<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Models\Wing;
use App\Domain\Support\BaseAction;
use App\Support\Tenancy\Contracts\TenancyContext;

/**
 * Module 1 — Create a wing (sub-structure of a building).
 * Wing code is unique per (building).
 */
final class CreateWingAction extends BaseAction
{
    public function __construct(
        private readonly TenancyContext $tenancy,
    ) {}

    public function execute(
        string $buildingId,
        string $code,
        string $name,
        ?string $notes = null,
    ): Wing {
        $estId = $this->tenancy->currentEstablishmentId();
        if ($estId === null) {
            throw new \DomainException('No active establishment in tenancy.');
        }

        return Wing::create([
            'establishment_id' => $estId,
            'building_id' => $buildingId,
            'code' => $code,
            'name' => $name,
            'notes' => $notes,
        ]);
    }
}