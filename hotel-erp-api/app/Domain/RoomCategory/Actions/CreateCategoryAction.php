<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Actions;

use App\Domain\RoomCategory\Actions\Inputs\CreateCategoryInput;
use App\Domain\RoomCategory\Events\RoomCategoryCreated;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Support\BaseAction;
use App\Support\Tenancy\Contracts\TenancyContext;

/**
 * Creates a new room category within the current establishment.
 *
 * The establishment_id is resolved from the active TenancyContext
 * (populated by the ScopeToCurrentEstablishment middleware on real
 * requests, or by the test setup). The Action does NOT trust the
 * client to pass establishment_id — the tenancy boundary is
 * enforced server-side.
 */
final class CreateCategoryAction extends BaseAction
{
    private readonly TenancyContext $tenancy;

    public function __construct(
        ?TenancyContext $tenancy = null,
    ) {
        $this->tenancy = $tenancy ?? app(TenancyContext::class);
    }

    public function execute(CreateCategoryInput $input): RoomCategory
    {
        $establishmentId = $this->tenancy->currentEstablishmentId();

        if ($establishmentId === null || $establishmentId === '') {
            throw new \RuntimeException(
                'CreateCategoryAction requires an active TenancyContext with a non-empty '
                . 'establishment_id. In production this is set by the ScopeToCurrentEstablishment '
                . 'middleware; in tests, the test setUp must bind it (e.g. via '
                . 'app(TenancyContext::class)->set($estId, null, $userId)).'
            );
        }

        return $this->transaction(function () use ($input, $establishmentId): RoomCategory {
            $category = RoomCategory::create([
                'establishment_id' => $establishmentId,
                'name' => $input->name,
                'description' => $input->description,
                'commercial_description' => $input->commercial_description,
                'standard_capacity' => $input->standard_capacity,
                'base_rate' => $input->base_rate,
                'photos' => $input->photos,
                'status' => $input->status,
            ]);

            $this->emit(new RoomCategoryCreated(
                roomCategory: $category,
                actorId: $input->actor_id,
            ));

            return $category;
        });
    }
}
