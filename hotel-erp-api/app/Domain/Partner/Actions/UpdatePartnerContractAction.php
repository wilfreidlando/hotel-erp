<?php

declare(strict_types=1);

namespace App\Domain\Partner\Actions;

use App\Domain\Partner\Actions\Inputs\UpdatePartnerContractInput;
use App\Domain\Partner\Events\PartnerContractUpdated;
use App\Domain\Partner\Models\PartnerContract;
use App\Domain\Support\BaseAction;

final class UpdatePartnerContractAction extends BaseAction
{
    public function execute(PartnerContract $contract, UpdatePartnerContractInput $input): PartnerContract
    {
        return $this->transaction(function () use ($contract, $input): PartnerContract {
            $contract->fill(array_filter([
                'rate_plan_id' => $input->rate_plan_id,
                'reference' => $input->reference,
                'commission_mode' => $input->commission_mode,
                'commission_rate' => $input->commission_rate,
                'valid_from' => $input->valid_from,
                'valid_until' => $input->valid_until,
                'is_active' => $input->is_active,
                'notes' => $input->notes,
            ], static fn ($v) => $v !== null));

            $contract->save();

            $this->emit(new PartnerContractUpdated(contract: $contract, actorId: $input->actor_id));

            return $contract;
        });
    }
}
