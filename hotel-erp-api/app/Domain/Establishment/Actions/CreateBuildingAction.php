<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Models\Building;
use App\Domain\Support\BaseAction;
use App\Support\Tenancy\Contracts\TenancyContext;

/**
 * Module 1 — Create a building.
 *
 * Vol.1 §Module 1 — physical structure. Building code is unique
 * per establishment (enforced by the unique constraint on
 * (establishment_id, code)).
 */
final class CreateBuildingAction extends BaseAction
{
    public function __construct(
        private readonly TenancyContext $tenancy,
    ) {}

    public function execute(
        string $code,
        string $name,
        int $floorsAboveGround = 0,
        int $floorsBelowGround = 0,
        ?int $buildYear = null,
        ?string $notes = null,
    ): Building {
        $estId = $this->tenancy->currentEstablishmentId();
        if ($estId === null) {
            throw new \DomainException('No active establishment in tenancy.');
        }

        return Building::create([
            'establishment_id' => $estId,
            'code' => $code,
            'name' => $name,
            'floors_above_ground' => $floorsAboveGround,
            'floors_below_ground' => $floorsBelowGround,
            'build_year' => $buildYear,
            'notes' => $notes,
        ]);
    }
}