<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Folio\Models\Folio;
use App\Domain\Reservation\Actions\PostNightlyRoomChargeAction;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Reservation\Models\ReservationStatus;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sprint M2 — Night audit.
 *
 * Scheduled once per day at 02:00 hotel-local time (see
 * `app/Console/Kernel.php`). Walks every CHECKED_IN reservation
 * whose stay covers `today`, and posts a room charge (+ optional
 * tourist tax) for the night on each line.
 *
 * Idempotent — PostNightlyRoomChargeAction is idempotent on
 * (reservation_line_id, occurred_at).
 *
 * Usage:
 *   php artisan night-audit:run
 *   php artisan night-audit:run --date=2026-08-15  (force backfill)
 *   php artisan night-audit:run --establishment-id=...          (one tenant)
 */
final class RunNightAudit extends Command
{
    protected $signature = 'night-audit:run
        {--date= : ISO date for the night to charge (default: today)}
        {--establishment-id= : Limit to a single establishment}';

    protected $description = 'Post nightly room charges for every checked-in reservation (idempotent).';

    public function handle(PostNightlyRoomChargeAction $action): int
    {
        $night = $this->option('date')
            ? CarbonImmutable::parse($this->option('date'))
            : CarbonImmutable::today();

        $establishmentQuery = Establishment::query()->where('is_active', true);
        if ($this->option('establishment-id')) {
            $establishmentQuery->where('id', $this->option('establishment-id'));
        }
        $establishments = $establishmentQuery->pluck('id');

        $totalLines = 0;
        $totalCharges = 0;

        foreach ($establishments as $establishmentId) {
            // Walk every CHECKED_IN reservation that is currently
            // covering $night (i.e. check_in_date <= night < check_out_date).
            $reservationIds = Reservation::query()
                ->where('establishment_id', $establishmentId)
                ->where('status', ReservationStatus::CHECKED_IN)
                ->whereDate('check_in_date', '<=', $night)
                ->whereDate('check_out_date', '>', $night)
                ->pluck('id');

            if ($reservationIds->isEmpty()) {
                continue;
            }

            $lines = ReservationLine::query()
                ->whereIn('reservation_id', $reservationIds)
                ->whereNotNull('room_id') // skip lines without a physical room
                ->get();

            foreach ($lines as $line) {
                try {
                    [$roomCharge, $taxCharge] = $action->execute($line, $night);
                    $totalLines++;
                    $totalCharges += $taxCharge !== null ? 2 : 1;
                } catch (\Throwable $e) {
                    Log::error('Night audit: failed for reservation line', [
                        'reservation_line_id' => $line->id,
                        'establishment_id' => $establishmentId,
                        'night' => $night->toDateString(),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        $this->info(sprintf(
            'Night audit %s: %d lines, %d charges.',
            $night->toDateString(),
            $totalLines,
            $totalCharges,
        ));

        return self::SUCCESS;
    }
}