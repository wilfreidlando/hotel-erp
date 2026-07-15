<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Actions\Inputs\UpdateEstablishmentInput;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\BaseAction;

/**
 * Updates an existing establishment. Only the fields explicitly set
 * on the input are applied (the DTO is the "patch" payload).
 *
 * Returns the updated, refreshed model.
 */
final class UpdateEstablishmentAction extends BaseAction
{
    public function execute(Establishment $establishment, UpdateEstablishmentInput $input): Establishment
    {
        return $this->transaction(function () use ($establishment, $input): Establishment {
            $updates = array_filter([
                'name' => $input->name,
                'legal_name' => $input->legal_name,
                'tax_id' => $input->tax_id,
                'country_code' => $input->country_code,
                'timezone' => $input->timezone,
                'currency' => $input->currency,
                'star_rating' => $input->star_rating,
                'category' => $input->category,
                'brand_id' => $input->brand_id,
                'address' => $input->address,
                'coordinates' => $input->coordinates,
                'check_in_time' => $input->check_in_time,
                'check_out_time' => $input->check_out_time,
                'settings' => $input->settings,
                'status' => $input->status,
            ], static fn ($v) => $v !== null);

            if ($updates !== []) {
                $establishment->update($updates);
            }

            return $establishment->refresh();
        });
    }
}
