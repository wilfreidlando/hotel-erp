<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Models\Floor;
use App\Domain\Establishment\Models\Wing;
use App\Domain\Support\BaseAction;
use App\Support\Tenancy\Contracts\TenancyContext;

/**
 * Module 1 — Create a floor.
 *
 * A floor belongs to a building and OPTIONALLY to a wing of that
 * building. The (building_id, wing_id, level) tuple is unique —
 * prevents duplicate floor numbers for the same wing.
 *
 * Validation: level ranges from -10 (deepest underground) to +200
 * (skyscrapers). The action refuses impossible values.
 */
final class CreateFloorAction extends BaseAction
{
    private const MIN_LEVEL = -10;
    private const MAX_LEVEL = 200;

    public function __construct(
        private readonly TenancyContext $tenancy,
    ) {}

    public function execute(
        string $buildingId,
        int $level,
        ?string $wingId = null,
        ?string $name = null,
        ?string $notes = null,
    ): Floor {
        if ($level < self::MIN_LEVEL || $level > self::MAX_LEVEL) {
            throw new \InvalidArgumentException(sprintf(
                'Floor level must be between %d and %d (given %d).',
                self::MIN_LEVEL, self::MAX_LEVEL, $level,
            ));
        }
        if ($wingId !== null) {
            $wing = Wing::findOrFail($wingId);
            if ($wing->building_id !== $buildingId) {
                throw new \InvalidArgumentException(
                    "Wing {$wingId} does not belong to building {$buildingId}."
                );
            }
        }

        $estId = $this->tenancy->currentEstablishmentId();
        if ($estId === null) {
            throw new \DomainException('No active establishment in tenancy.');
        }

        return Floor::create([
            'establishment_id' => $estId,
            'building_id' => $buildingId,
            'wing_id' => $wingId,
            'level' => $level,
            'name' => $name,
            'notes' => $notes,
        ]);
    }
}