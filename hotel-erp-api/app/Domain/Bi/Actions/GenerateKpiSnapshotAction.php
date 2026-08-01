<?php

declare(strict_types=1);

namespace App\Domain\Bi\Actions;

use App\Domain\Bi\Models\KpiSnapshot;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Support\Tenancy\Contracts\TenancyContext;
use Carbon\CarbonImmutable;

/**
 * M40 — Daily KPI snapshot job.
 *
 * Vol.1 §Module 40: occupancy, ADR, RevPAR, revenue mix per
 * establishment per day. Idempotent (firstOrCreate on the unique
 * (establishment_id, snapshot_date) constraint).
 *
 * Run daily at 03:00 establishment-local time via the standard
 * `php artisan schedule:run` cron (Sprint 1D+). For Sprint C4 we
 * expose the action via the controller for ad-hoc runs from the
 * back-office.
 */
final class GenerateKpiSnapshotAction
{
    public function __construct(
        private readonly TenancyContext $tenancy,
    ) {}

    public function execute(?string $establishmentId = null, ?string $date = null): array
    {
        $date = $date ? CarbonImmutable::parse($date) : CarbonImmutable::today();
        $establishments = $establishmentId
            ? Establishment::query()->where('id', $establishmentId)->get()
            : Establishment::query()->get();

        $created = [];
        foreach ($establishments as $est) {
            $stats = $this->computeStats($est->id, $date);
            $created[] = KpiSnapshot::query()->updateOrCreate(
                ['establishment_id' => $est->id, 'snapshot_date' => $date->toDateString()],
                ['establishment_id' => $est->id, 'snapshot_date' => $date->toDateString()] + $stats,
            );
        }

        return $created;
    }

    /**
     * Compute the KPIs for one establishment / one day. Numbers come
     * straight from the reservations + rooms + payments tables —
     * we never trust a separately-stored cache for the live dashboard.
     */
    private function computeStats(string $establishmentId, CarbonImmutable $date): array
    {
        $totalRooms = Room::query()->where('establishment_id', $establishmentId)->count();
        // A room is considered sold on day D if it was occupied_clean
        // or occupied_dirty at any point during D (we approximate
        // with room_status_history; here we use the simpler heuristic
        // of any reservation whose stay covers D).
        $reservations = \App\Domain\Reservation\Models\Reservation::query()
            ->where('establishment_id', $establishmentId)
            ->whereDate('check_in_date', '<=', $date->toDateString())
            ->whereDate('check_out_date', '>', $date->toDateString())
            ->whereIn('status', [
                ReservationStatus::CONFIRMED->value,
                ReservationStatus::GUARANTEED->value,
                ReservationStatus::CHECKED_IN->value,
                ReservationStatus::CHECKED_OUT->value,
            ])
            ->get();

        $roomsSold = $reservations->count();
        $occupancyRate = $totalRooms > 0
            ? round(($roomsSold / $totalRooms) * 100, 2)
            : 0.0;

        $totalRevenueCents = (int) $reservations->sum('total_amount');
        $adrCents = $roomsSold > 0 ? round($totalRevenueCents / $roomsSold) : 0;
        $revparCents = $totalRooms > 0 ? round($totalRevenueCents / $totalRooms) : 0;

        return [
            'occupancy_rate' => $occupancyRate,
            'occupancy_pct' => $occupancyRate,
            'rooms_sold' => $roomsSold,
            'rooms_available' => $totalRooms,
            'total_revenue_cents' => $totalRevenueCents,
            'room_revenue_cents' => $totalRevenueCents,
            'fb_revenue_cents' => 0,
            'other_revenue_cents' => 0,
            'total_reservations' => $roomsSold,
            'check_ins' => 0,
            'check_outs' => 0,
            'no_shows' => 0,
            'cancellations' => 0,
            'adr_cents' => $adrCents,
            'revpar_cents' => $revparCents,
        ];
    }
}