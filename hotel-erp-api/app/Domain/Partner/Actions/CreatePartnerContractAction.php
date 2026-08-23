<?php

declare(strict_types=1);

namespace App\Domain\Partner\Actions;

use App\Domain\Partner\Actions\Inputs\CreatePartnerContractInput;
use App\Domain\Partner\Events\PartnerContractCreated;
use App\Domain\Partner\Models\PartnerContract;
use App\Domain\Support\BaseAction;
use App\Support\Tenancy\Contracts\TenancyContext;

/**
 * M12-2/M12-3 — pose un contrat pour un partenaire : conditions
 * négociées (rate_plan_id), grille de commission, fenêtre de
 * validité. Le contrat n'est opposable que pendant sa fenêtre
 * (voir Partner::activeContractFor()) — aucune vérification de
 * chevauchement ici : plusieurs contrats peuvent coexister
 * (historique), un seul est actif à une date donnée.
 */
final class CreatePartnerContractAction extends BaseAction
{
    private readonly TenancyContext $tenancy;

    public function __construct(?TenancyContext $tenancy = null)
    {
        $this->tenancy = $tenancy ?? app(TenancyContext::class);
    }

    public function execute(CreatePartnerContractInput $input): PartnerContract
    {
        $establishmentId = $this->tenancy->currentEstablishmentId();

        if ($establishmentId === null || $establishmentId === '') {
            throw new \RuntimeException(
                'CreatePartnerContractAction requires an active TenancyContext establishment_id.'
            );
        }

        return $this->transaction(function () use ($input, $establishmentId): PartnerContract {
            $contract = PartnerContract::create([
                'establishment_id' => $establishmentId,
                'partner_id' => $input->partner_id,
                'rate_plan_id' => $input->rate_plan_id,
                'reference' => $input->reference,
                'commission_mode' => $input->commission_mode,
                'commission_rate' => $input->commission_rate,
                'valid_from' => $input->valid_from,
                'valid_until' => $input->valid_until,
                'is_active' => $input->is_active,
                'notes' => $input->notes,
            ]);

            $this->emit(new PartnerContractCreated(contract: $contract, actorId: $input->actor_id));

            return $contract;
        });
    }
}
