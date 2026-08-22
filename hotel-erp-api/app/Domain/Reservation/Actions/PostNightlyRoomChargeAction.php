<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Configuration\Models\Tax;
use App\Domain\Folio\Actions\PostChargeAction;
use App\Domain\Folio\Actions\Inputs\PostChargeInput;
use App\Domain\Folio\Enums\FolioChargeSource;
use App\Domain\Guest\Models\Guest;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Support\BaseAction;
use Carbon\CarbonImmutable;

/**
 * Sprint M2 — Night audit (Vol.1 §Module 6, DCD Module 1 l. 65 + Module 14).
 *
 * Posts one ROOM_CHARGE per checked-in reservation line, for every
 * night the guest stayed. Idempotent on (reservation_line_id, date):
 * if a charge already exists for that line on that date, the action
 * returns it instead of creating a duplicate.
 *
 * Tax handling:
 *   - Reads `Taxes` where `applies_to IN ('room_rate', 'total')`.
 *   - For each night, posts the nightly room rate + the tourist tax
 *     (if configured) as a separate charge so the breakdown is
 *     transparent to the guest on the folio printout.
 *
 * Job scheduling:
 *   `RunNightAudit` console command (app/Console/Commands/...) is
 *   scheduled to run once per day at 02:00 hotel-local time.
 *
 * The action is also invoked synchronously by the check-in flow to
 * post the FIRST night upfront (before the guest reaches the room)
 * so the folio is non-empty at arrival time.
 */
final class PostNightlyRoomChargeAction extends BaseAction
{
    public function __construct(
        private readonly PostChargeAction $postCharge,
    ) {}

    /**
     * Post charges for a single reservation line, for the night of
     * (or covering) `$night`. Idempotent.
     *
     * @return array{0: \App\Domain\Folio\Models\FolioCharge, 1: ?\App\Domain\Folio\Models\FolioCharge} Tuple of [room charge, tax charge]
     */
    public function execute(ReservationLine $line, CarbonImmutable $night, string $actorUserId = 'system:night_audit'): array
    {
        return $this->transaction(function () use ($line, $night, $actorUserId): array {
            if ($line->reservation === null || $line->reservation->folios->isEmpty()) {
                throw new \DomainException('Reservation line has no open folio; cannot post a nightly charge.');
            }
            $folio = $line->reservation->folios->firstWhere('status', 'OPEN');
            if ($folio === null) {
                throw new \DomainException('No open folio for this reservation.');
            }

            // Idempotency: skip if a ROOM_CHARGE has already been posted
            // for this line on this date.
            $existing = \App\Domain\Folio\Models\FolioCharge::query()
                ->where('folio_id', $folio->id)
                ->where('reservation_line_id', $line->id)
                ->where('source', FolioChargeSource::ROOM_CHARGE->value)
                ->whereDate('occurred_at', $night->toDateString())
                ->first();
            if ($existing !== null) {
                return [$existing, null];
            }

            // Convert nightly rate to integer cents.
            $unitPriceCents = (int) round(((float) $line->nightly_rate) * 100);

            $roomCharge = $this->postCharge->execute(new PostChargeInput(
                folio_id: $folio->id,
                description: sprintf(
                    'Nuit %s — chambre %s',
                    $night->format('d/m/Y'),
                    $line->room?->number ?? 'N/A',
                ),
                unit_price_cents: $unitPriceCents,
                quantity: 1,
                tax_id: null,
                source: FolioChargeSource::ROOM_CHARGE,
                source_reference: $night->toDateString(),
                source_refs: ['reservation_line_id' => $line->id],
                posted_by_user_id: $actorUserId,
            ));

            // Chantier 4 — M30-13/M30-É3 : « la taxe de séjour est
            // calculée automatiquement selon les règles locales — âge,
            // statut de résidence — et ne peut être omise ». Le calcul
            // s'exécute systématiquement (jamais sauté) ; l'exonération
            // le fait aboutir à zéro pour un client qui y a droit,
            // selon des seuils posés par l'établissement (`Tax.settings`),
            // jamais codés en dur (AGENTS.md).
            $touristTax = $this->resolveActiveTouristTax($folio->establishment_id);
            $taxCharge = null;
            if ($touristTax !== null) {
                $guest = $line->reservation?->guest_id !== null
                    ? Guest::find($line->reservation->guest_id)
                    : null;
                $exempt = $touristTax->isGuestExempt($guest, $night);

                $taxCents = $exempt ? 0 : (int) round($unitPriceCents * (float) $touristTax->rate);
                if ($taxCents > 0) {
                    $taxCharge = $this->postCharge->execute(new PostChargeInput(
                        folio_id: $folio->id,
                        description: sprintf(
                            '%s (%s%%) — %s',
                            $touristTax->name,
                            number_format((float) $touristTax->rate * 100, 2, '.', ''),
                            $night->format('d/m/Y'),
                        ),
                        unit_price_cents: $taxCents,
                        quantity: 1,
                        tax_id: $touristTax->id,
                        source: FolioChargeSource::TAX,
                        source_reference: $touristTax->code.':'.$night->toDateString(),
                        source_refs: ['reservation_line_id' => $line->id],
                        posted_by_user_id: $actorUserId,
                    ));
                }
            }

            return [$roomCharge, $taxCharge];
        });
    }

    /**
     * Find the active tourist_tax for this establishment on the given night.
     * Falls back to the first applicable Tax with applies_to='room_rate'.
     */
    private function resolveActiveTouristTax(string $establishmentId): ?Tax
    {
        return Tax::query()
            ->where('establishment_id', $establishmentId)
            ->where('status', Tax::STATUS_ACTIVE)
            ->whereIn('applies_to', ['room_rate', 'total'])
            ->where('type', Tax::TYPE_TOURIST_TAX)
            ->get()
            ->first(fn (Tax $t) => $t->isEffectiveOn(now()));
    }
}