<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions\Inputs;

use Carbon\CarbonImmutable;

/**
 * ADR-0063 — une chambre demandée au sein d'une réservation de
 * groupe. Porte tout ce que {@see CreateReservationAction} a besoin
 * de savoir pour CETTE chambre ; les champs communs au groupe
 * (organisateur, partenaire, devise…) vivent sur
 * {@see CreateGroupReservationInput}.
 */
final readonly class GroupRoomRequest
{
    public function __construct(
        public ?string $room_category_id,
        public ?string $rate_plan_id,
        public CarbonImmutable $check_in_date,
        public CarbonImmutable $check_out_date,
        public int $adults,
        public int $children,
        /** @var array<int,int>|null */
        public ?array $child_ages = null,
        /** Occupant de cette chambre — replie sur l'organisateur du groupe si non fourni. */
        public ?string $guest_full_name = null,
        public ?string $guest_id = null,
        public ?string $guest_email = null,
        public ?string $guest_phone = null,
    ) {}

    /**
     * @param array<string,mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            room_category_id: $row['room_category_id'] ?? null,
            rate_plan_id: $row['rate_plan_id'] ?? null,
            check_in_date: CarbonImmutable::parse((string) $row['check_in_date']),
            check_out_date: CarbonImmutable::parse((string) $row['check_out_date']),
            adults: (int) ($row['adults'] ?? 1),
            children: (int) ($row['children'] ?? 0),
            child_ages: isset($row['child_ages']) && is_array($row['child_ages'])
                ? array_map(static fn (mixed $age): int => (int) $age, $row['child_ages'])
                : null,
            guest_full_name: $row['guest_full_name'] ?? null,
            guest_id: $row['guest_id'] ?? null,
            guest_email: $row['guest_email'] ?? null,
            guest_phone: $row['guest_phone'] ?? null,
        );
    }
}
