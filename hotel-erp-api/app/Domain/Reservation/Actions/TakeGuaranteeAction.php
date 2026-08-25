<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Configuration\Models\GuaranteePolicy;
use App\Domain\Reservation\Events\GuaranteeTaken;
use App\Domain\Reservation\Exceptions\GuaranteeTypeNotAllowedException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Support\BaseAction;

/**
 * Module 9 — Capture a guarantee on a reservation.
 *
 * Accepted types: CARD, DEPOSIT, AGENCY. NONE removes a previously
 * captured guarantee. Capturing a guarantee transitions the
 * reservation to GUARANTEED when the previous state is CONFIRMED;
 * from CHECKED_IN the state is preserved (already in-house).
 *
 * `guarantee_reference` is opaque to the engine — typically the
 * tokenised card or the deposit slip number. NEVER log it raw.
 *
 * Chantier 30 — le type saisi ici est désormais confronté à la
 * `GuaranteePolicy` active de l'établissement (`guarantee_type` :
 * none | deposit_percent | deposit_fixed | card_imprint — un
 * vocabulaire distinct de celui-ci, jamais aligné jusqu'ici). Le
 * mapping retenu, faute d'un vocabulaire commun défini côté produit :
 * une politique `deposit_percent`/`deposit_fixed` n'autorise que
 * DEPOSIT ; `card_imprint` n'autorise que CARD ; AGENCY reste toujours
 * autorisé (garantie portée par une agence tierce, orthogonale au
 * choix dépôt/carte de l'établissement) ; NONE reste toujours
 * autorisé (annule une garantie déjà prise). Sans politique active,
 * ou avec `guarantee_type = none`, aucune restriction n'est imposée —
 * signalé au porteur produit comme un vocabulaire à unifier
 * explicitement (fiche M06, écart M6-É15).
 */
final class TakeGuaranteeAction extends BaseAction
{
    public const TYPE_NONE = 'NONE';
    public const TYPE_CARD = 'CARD';
    public const TYPE_DEPOSIT = 'DEPOSIT';
    public const TYPE_AGENCY = 'AGENCY';

    public const ALLOWED_TYPES = [
        self::TYPE_NONE,
        self::TYPE_CARD,
        self::TYPE_DEPOSIT,
        self::TYPE_AGENCY,
    ];

    public function execute(
        Reservation $reservation,
        string $guaranteeType,
        ?string $guaranteeReference,
        string $actorId,
    ): Reservation {
        if (! in_array($guaranteeType, self::ALLOWED_TYPES, true)) {
            throw new \InvalidArgumentException("Unknown guarantee type: {$guaranteeType}");
        }

        $this->assertAllowedByPolicy($reservation, $guaranteeType);

        return $this->transaction(function () use ($reservation, $guaranteeType, $guaranteeReference, $actorId): Reservation {
            $current = $reservation->statusEnum();

            // From CONFIRMED, capturing a non-NONE guarantee moves
            // the reservation to GUARANTEED. From any other state
            // the status is left alone (e.g. CHECKED_IN already
            // implies the guest is on-site).
            $newStatus = null;
            if ($guaranteeType !== self::TYPE_NONE
                && $current === ReservationStatus::CONFIRMED
            ) {
                $newStatus = ReservationStatus::GUARANTEED;
            }

            $reservation->update([
                'guarantee_type' => $guaranteeType === self::TYPE_NONE ? null : $guaranteeType,
                'guarantee_reference' => $guaranteeType === self::TYPE_NONE ? null : $guaranteeReference,
                'guarantee_taken_at' => $guaranteeType === self::TYPE_NONE ? null : now(),
                // Cast `status` expects an enum (see Reservation::$casts),
                // so we pass the enum directly. Without the explicit
                // cast, the column is written as the enum's string
                // value via Eloquent's enum cast.
                'status' => $newStatus !== null ? $newStatus->value : $current->value,
            ]);

            $fresh = $reservation->fresh();

            $this->emit(new GuaranteeTaken(
                reservation: $fresh,
                guaranteeType: $guaranteeType,
                actorId: $actorId,
            ));

            return $fresh;
        });
    }

    private function assertAllowedByPolicy(Reservation $reservation, string $guaranteeType): void
    {
        if ($guaranteeType === self::TYPE_NONE || $guaranteeType === self::TYPE_AGENCY) {
            return;
        }

        $policy = GuaranteePolicy::query()
            ->where('establishment_id', $reservation->establishment_id)
            ->where('is_active', true)
            ->first();

        if ($policy === null || $policy->guarantee_type === GuaranteePolicy::TYPE_NONE) {
            return;
        }

        $allowed = match ($policy->guarantee_type) {
            GuaranteePolicy::TYPE_DEPOSIT_PERCENT, GuaranteePolicy::TYPE_DEPOSIT_FIXED => self::TYPE_DEPOSIT,
            GuaranteePolicy::TYPE_CARD_IMPRINT => self::TYPE_CARD,
            default => null,
        };

        if ($allowed !== null && $guaranteeType !== $allowed) {
            throw new GuaranteeTypeNotAllowedException(
                guaranteeType: $guaranteeType,
                policyGuaranteeType: $policy->guarantee_type,
            );
        }
    }
}
