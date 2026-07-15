<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions\Inputs;

use App\Http\Requests\Api\V1\Reservation\CreateReservationRequest;
use Carbon\CarbonImmutable;

/**
 * Input DTO for creating a reservation.
 *
 * Constructed once at the controller boundary, then passed verbatim
 * into {@see \App\Domain\Reservation\Actions\CreateReservationAction}.
 * No HTTP coupling leaks past this class.
 */
final readonly class CreateReservationInput
{
    /**
     * @param array<string,mixed> $metadata
     */
    public function __construct(
        public string $reference,
        public string $source,
        public ?string $channel,
        public ?string $guest_id,
        public string $guest_full_name,
        public ?string $guest_email,
        public ?string $guest_phone,
        public string $guest_locale,
        public ?string $guest_country_code,
        public CarbonImmutable $check_in_date,
        public CarbonImmutable $check_out_date,
        public int $adults,
        public int $children,
        public int $infants,
        public ?string $room_category_id,
        public ?string $rate_plan_id,
        public string $currency,
        public ?string $special_requests,
        public array $metadata,
        public ?string $created_by_user_id,
        public bool $created_offline,
        public ?string $terminal_id,
        public ?string $idempotency_key,
        public int $lamport_seq,
    ) {}

    public static function fromRequest(CreateReservationRequest $request): self
    {
        return new self(
            reference: (string) $request->validated('reference'),
            source: (string) $request->validated('source', 'DIRECT'),
            channel: $request->validated('channel'),
            guest_id: $request->validated('guest_id'),
            guest_full_name: (string) $request->validated('guest_full_name'),
            guest_email: $request->validated('guest_email'),
            guest_phone: $request->validated('guest_phone'),
            guest_locale: (string) $request->validated('guest_locale', 'fr-FR'),
            guest_country_code: $request->validated('guest_country_code'),
            check_in_date: CarbonImmutable::parse((string) $request->validated('check_in_date')),
            check_out_date: CarbonImmutable::parse((string) $request->validated('check_out_date')),
            adults: (int) $request->validated('adults', 1),
            children: (int) $request->validated('children', 0),
            infants: (int) $request->validated('infants', 0),
            room_category_id: $request->validated('room_category_id'),
            rate_plan_id: $request->validated('rate_plan_id'),
            currency: (string) $request->validated('currency', 'EUR'),
            special_requests: $request->validated('special_requests'),
            metadata: (array) $request->validated('metadata', []),
            created_by_user_id: (string) $request->user()?->getAuthIdentifier(),
            created_offline: (bool) $request->validated('created_offline', false),
            terminal_id: $request->validated('terminal_id'),
            idempotency_key: $request->validated('idempotency_key'),
            lamport_seq: (int) $request->validated('lamport_seq', 0),
        );
    }
}
