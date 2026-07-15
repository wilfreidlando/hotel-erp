<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Actions\Inputs\CreateEstablishmentInput;
use App\Domain\Establishment\Events\EstablishmentCreated;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\BaseAction;

/**
 * Creates a new establishment. The action is the SOLE place that
 * decides how an establishment is born — it is invoked by the
 * controller, by the seeder, by the factory, or by a future
 * onboarding wizard, and the behavior is identical.
 *
 * Inputs are a transport DTO (`CreateEstablishmentInput`); the
 * action has no HTTP coupling.
 *
 * Flow:
 *   - Open a transaction.
 *   - Persist the establishment.
 *   - Emit `EstablishmentCreated` (queued listeners handle side effects).
 *   - Return the persisted model.
 */
final class CreateEstablishmentAction extends BaseAction
{
    public function execute(CreateEstablishmentInput $input): Establishment
    {
        return $this->transaction(function () use ($input) {
            // Vol.1 §Module 1 Règle de gestion:
            //   "Un établissement ne peut être mis en exploitation tant que
            //    sa devise et ses taxes ne sont pas définies."
            // The DB defaults devise='EUR' and tax_id=NULL. If the caller
            // passed an empty tax_id, we leave the establishment in DRAFT
            // status so the onboarding wizard can collect the missing
            // regulatory info before activation.
            $status = empty($input->tax_id) || empty($input->currency)
                ? Establishment::STATUS_DRAFT
                : Establishment::STATUS_ACTIVE;

            $establishment = Establishment::create([
                'group_id' => $input->group_id,
                'brand_id' => $input->brand_id,
                'name' => $input->name,
                'legal_name' => $input->legal_name,
                'tax_id' => $input->tax_id,
                'country_code' => $input->country_code,
                'timezone' => $input->timezone,
                'currency' => $input->currency,
                'star_rating' => $input->star_rating,
                'category' => $input->category,
                'status' => $status,
                'address' => $input->address,
                'coordinates' => $input->coordinates,
                'check_in_time' => $input->check_in_time,
                'check_out_time' => $input->check_out_time,
                'settings' => $input->settings,
            ]);

            $this->emit(new EstablishmentCreated(
                establishment: $establishment,
                actorId: $input->actor_id,
            ));

            return $establishment;
        });
    }
}
