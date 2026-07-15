<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\UpdateTaxInput;
use App\Domain\Configuration\Events\TaxUpdated;
use App\Domain\Configuration\Models\Tax;
use App\Domain\Support\BaseAction;

final class UpdateTaxAction extends BaseAction
{
    public function execute(Tax $tax, UpdateTaxInput $input): Tax
    {
        return $this->transaction(function () use ($tax, $input) {
            $data = array_filter([
                'name' => $input->name ?? $input->name_,
                'type' => $input->type,
                'rate' => $input->rate,
                'min_amount' => $input->min_amount,
                'max_amount' => $input->max_amount,
                'applies_to' => $input->applies_to,
                'is_inclusive' => $input->is_inclusive,
                'effective_from' => $input->effective_from,
                'effective_until' => $input->effective_until,
                'status' => $input->status,
                'settings' => $input->settings,
            ], fn ($v) => $v !== null);

            $tax->update($data);
            $tax->refresh();

            $this->emit(new TaxUpdated(tax: $tax, actorId: $input->actor_id));

            return $tax;
        });
    }
}
