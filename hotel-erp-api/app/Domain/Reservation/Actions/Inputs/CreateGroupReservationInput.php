<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions\Inputs;

/**
 * ADR-0063 — enveloppe d'une réservation de groupe : l'organisateur
 * et le contexte commun (source, devise, partenaire éventuel), plus
 * la liste des chambres demandées ({@see GroupRoomRequest}).
 */
final readonly class CreateGroupReservationInput
{
    /**
     * @param list<GroupRoomRequest> $rooms
     */
    public function __construct(
        public string $reference,
        public string $organizer_name,
        /** Fiche client déjà connue de l'organisateur, si applicable. `null` → une fiche minimale est créée, comme pour tout walk-in (M9-É22). */
        public ?string $organizer_guest_id,
        public ?string $organizer_email,
        public ?string $organizer_phone,
        public string $organizer_locale,
        public ?string $organizer_country_code,
        public string $source,
        public ?string $channel,
        public string $currency,
        public ?string $partner_id,
        public ?string $created_by_user_id,
        public array $rooms,
        /**
         * ADR-0063 — dépôt fourni par l'appelant, vérifié contre
         * `GroupBookingPolicy.deposit_required_percent` si applicable.
         * `null` refusé (`GroupDepositRequiredException`) si un dépôt
         * est exigé et qu'aucun n'est fourni.
         */
        public ?string $deposit_amount = null,
        public ?string $deposit_method = null,
    ) {}

    /**
     * @param array<string,mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            reference: (string) $data['reference'],
            organizer_name: (string) $data['organizer_name'],
            organizer_guest_id: $data['organizer_guest_id'] ?? null,
            organizer_email: $data['organizer_email'] ?? null,
            organizer_phone: $data['organizer_phone'] ?? null,
            organizer_locale: (string) ($data['organizer_locale'] ?? 'fr-FR'),
            organizer_country_code: $data['organizer_country_code'] ?? null,
            source: (string) ($data['source'] ?? 'DIRECT'),
            channel: $data['channel'] ?? null,
            currency: (string) ($data['currency'] ?? 'XAF'),
            partner_id: $data['partner_id'] ?? null,
            created_by_user_id: $data['created_by_user_id'] ?? null,
            rooms: array_map(
                static fn (array $room): GroupRoomRequest => GroupRoomRequest::fromArray($room),
                $data['rooms'] ?? [],
            ),
            deposit_amount: isset($data['deposit_amount']) ? (string) $data['deposit_amount'] : null,
            deposit_method: $data['deposit_method'] ?? null,
        );
    }
}
