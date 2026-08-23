<?php

declare(strict_types=1);

namespace App\Domain\Partner\Actions;

use App\Domain\Partner\Actions\Inputs\UpdatePartnerInput;
use App\Domain\Partner\Events\PartnerUpdated;
use App\Domain\Partner\Models\Partner;
use App\Domain\Support\BaseAction;

final class UpdatePartnerAction extends BaseAction
{
    public function execute(Partner $partner, UpdatePartnerInput $input): Partner
    {
        return $this->transaction(function () use ($partner, $input): Partner {
            $partner->fill(array_filter([
                'type' => $input->type,
                'name' => $input->name,
                'legal_name' => $input->legal_name,
                'tax_id' => $input->tax_id,
                'contact_name' => $input->contact_name,
                'email' => $input->email,
                'phone' => $input->phone,
                'address' => $input->address,
                'is_active' => $input->is_active,
            ], static fn ($v) => $v !== null));

            $partner->save();

            $this->emit(new PartnerUpdated(partner: $partner, actorId: $input->actor_id));

            return $partner;
        });
    }
}
