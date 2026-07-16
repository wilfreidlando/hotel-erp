<?php

declare(strict_types=1);

namespace App\Domain\Services\Actions;

use App\Domain\Configuration\Services\TaxResolver;
use App\Domain\Services\Actions\Inputs\CreateSpaBookingInput;
use App\Domain\Services\Events\SpaBookingCreated;
use App\Domain\Services\Models\SpaBooking;
use App\Domain\Services\Models\SpaService;
use App\Domain\Support\BaseAction;

/**
 * Book a spa slot (Module 21).
 *
 * Reuses `TaxResolver::resolveFor($spaService)` to snapshot the central
 * tax rate at booking time. The total posted to the folio on completion
 * uses the same snapshot, so historical bookings remain stable.
 */
final class CreateSpaBookingAction extends BaseAction
{
    public function execute(CreateSpaBookingInput $input): SpaBooking
    {
        return $this->transaction(function () use ($input): SpaBooking {
            /** @var SpaService $service */
            $service = SpaService::findOrFail($input->service_id);

            $taxRate = (float) TaxResolver::snapshotRate(TaxResolver::resolveFor($service));
            $price = (float) $service->price;
            $total = round($price * (1 + $taxRate), 2);

            $start = \Illuminate\Support\Carbon::parse($input->scheduled_at);
            $end = $start->copy()->addMinutes($service->duration_minutes);

            $booking = SpaBooking::create([
                'establishment_id' => $input->establishment_id,
                'service_id' => $service->id,
                'practitioner_id' => $input->practitioner_id,
                'resource_id' => $input->resource_id,
                'guest_id' => $input->guest_id,
                'guest_name' => $input->guest_name,
                'scheduled_at' => $start,
                'scheduled_end_at' => $end,
                'status' => SpaBooking::STATUS_SCHEDULED,
                'total' => $total,
                'currency' => 'EUR',
                'notes' => $input->notes,
            ]);

            $this->emit(new SpaBookingCreated($booking));

            return $booking->fresh();
        });
    }
}
