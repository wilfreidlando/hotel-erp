<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions\Inputs;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Input DTO for the pricing-engine quote endpoint.
 *
 * Mirrors the fields that drive pricing (rate plan + room category +
 * dates + occupancy), stripped of guest identity.
 *
 * `rate_plan_id` and `room_category_id` are optional — when omitted,
 * the pricing engine returns the best-available-rate across every
 * applicable plan × category combination. When supplied, it scopes
 * the quote to a single offer.
 */
final readonly class QuoteRequestInput
{
    public function __construct(
        public ?string $rate_plan_id,
        public ?string $room_category_id,
        public CarbonImmutable $check_in_date,
        public CarbonImmutable $check_out_date,
        public int $adults,
        public int $children,
        /**
         * Chantier 30 — M9, ChildrenPolicy : un âge par enfant, même
         * longueur que `children`. `null`/vide si aucun âge fourni —
         * la politique enfants ne s'applique alors pas (repli sans
         * surcoût, plutôt qu'une erreur bloquante sur une réservation
         * existante créée avant l'ajout de ce champ).
         *
         * @var array<int,int>|null
         */
        public ?array $child_ages = null,
        /**
         * Chantier 28 — M8-14/15 : code promotionnel optionnel, vérifié
         * et appliqué par {@see ApplyPromoCodeAction}. `null` = pas de
         * réduction demandée.
         */
        public ?string $promo_code = null,
        /**
         * ADR-0063 — remise de tarif de groupe (`GroupBookingPolicy
         * .group_rate_discount_percent`), transmise par
         * `CreateGroupReservationAction` uniquement quand le groupe
         * atteint son seuil ET qu'aucun tarif négocié partenaire n'a
         * déjà imposé son propre prix. `null` = aucune remise.
         */
        public ?string $group_discount_percent = null,
    ) {}

    /**
     * Builds the input from a FormRequest (or any array-shaped payload).
     * The two nullable UUIDs come through as null when omitted — that
     * is the signal "search everything available" for the action.
     *
     * @param array<string,mixed> $row
     */
    public static function fromPayload(array $row): self
    {
        return new self(
            rate_plan_id: self::nullifyUuid($row['rate_plan_id'] ?? null),
            room_category_id: self::nullifyUuid($row['room_category_id'] ?? null),
            check_in_date: CarbonImmutable::parse((string) $row['check_in_date']),
            check_out_date: CarbonImmutable::parse((string) $row['check_out_date']),
            adults: (int) ($row['adults'] ?? 1),
            children: (int) ($row['children'] ?? 0),
            child_ages: isset($row['child_ages']) && is_array($row['child_ages'])
                ? array_map(static fn (mixed $age): int => (int) $age, $row['child_ages'])
                : null,
            promo_code: isset($row['promo_code']) && trim((string) $row['promo_code']) !== ''
                ? trim((string) $row['promo_code'])
                : null,
            group_discount_percent: isset($row['group_discount_percent'])
                ? (string) $row['group_discount_percent']
                : null,
        );
    }

    public static function fromRequest(Request $request): self
    {
        return self::fromPayload($request->validated());
    }

    /**
     * Coerce empty strings / whitespace to null so the database
     * "find by id" calls receive a proper null instead of an invalid
     * empty UUID.
     */
    private static function nullifyUuid(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $string = trim((string) $value);
        return $string === '' ? null : $string;
    }
}
