<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\CreateTaxInput;
use App\Domain\Configuration\Events\TaxCreated;
use App\Domain\Configuration\Models\Tax;
use App\Domain\Support\BaseAction;

final class CreateTaxAction extends BaseAction
{
    public function execute(CreateTaxInput $input): Tax
    {
        return $this->transaction(function () use ($input) {
            $tax = Tax::create([
                'establishment_id' => $input->establishment_id,
                'name' => $input->name,
                'code' => $input->code,
                'type' => $input->type,
                'rate' => $input->rate,
                'min_amount' => $input->min_amount,
                'max_amount' => $input->max_amount,
                'applies_to' => $input->applies_to,
                'is_inclusive' => $input->is_inclusive,
                'effective_from' => $input->effective_from,
                'effective_until' => $input->effective_until,
                'settings' => $input->settings,
                'status' => Tax::STATUS_ACTIVE,
            ]);

            $this->emit(new TaxCreated(tax: $tax, actorId: $input->actor_id));

            return $tax;
        });
    }
}
