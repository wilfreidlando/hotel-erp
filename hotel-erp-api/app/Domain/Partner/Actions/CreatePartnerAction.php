<?php

declare(strict_types=1);

namespace App\Domain\Partner\Actions;

use App\Domain\Partner\Actions\Inputs\CreatePartnerInput;
use App\Domain\Partner\Events\PartnerCreated;
use App\Domain\Partner\Models\Partner;
use App\Domain\Support\BaseAction;
use App\Support\Tenancy\Contracts\TenancyContext;

/**
 * M12-1 — crée un partenaire B2B (agence, tour-opérateur, entreprise)
 * pour l'établissement courant. Fiche par établissement (D-073) : un
 * même partenaire du monde réel qui travaille avec plusieurs hôtels
 * d'un groupe a une fiche distincte dans chacun.
 */
final class CreatePartnerAction extends BaseAction
{
    private readonly TenancyContext $tenancy;

    public function __construct(?TenancyContext $tenancy = null)
    {
        $this->tenancy = $tenancy ?? app(TenancyContext::class);
    }

    public function execute(CreatePartnerInput $input): Partner
    {
        $establishmentId = $this->tenancy->currentEstablishmentId();

        if ($establishmentId === null || $establishmentId === '') {
            throw new \RuntimeException(
                'CreatePartnerAction requires an active TenancyContext establishment_id.'
            );
        }

        return $this->transaction(function () use ($input, $establishmentId): Partner {
            $partner = Partner::create([
                'establishment_id' => $establishmentId,
                'type' => $input->type,
                'name' => $input->name,
                'legal_name' => $input->legal_name,
                'tax_id' => $input->tax_id,
                'contact_name' => $input->contact_name,
                'email' => $input->email,
                'phone' => $input->phone,
                'address' => $input->address,
                'is_active' => $input->is_active,
            ]);

            $this->emit(new PartnerCreated(partner: $partner, actorId: $input->actor_id));

            return $partner;
        });
    }
}
