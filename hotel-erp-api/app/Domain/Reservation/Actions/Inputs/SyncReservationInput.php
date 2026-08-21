<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions\Inputs;

use Carbon\CarbonImmutable;

/**
 * Input DTO for the offline sync endpoint. Each row carries the
 * client-generated UUID, the desired state, and the Lamport sequence
 * for LWW conflict resolution. Server picks upsert-on-id semantics.
 */
final readonly class SyncReservationInput
{
    /**
     * @param array<string,mixed> $metadata
     */
    public function __construct(
        public ?string $id,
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
        public string $status,
        public ?string $special_requests,
        public array $metadata,
        public bool $created_offline,
        public ?string $terminal_id,
        public ?CarbonImmutable $synced_at,
        public int $lamport_seq,
        public ?string $idempotency_key,
        /**
         * M9-27/M9-É17 — raison de la dérogation managériale tracée à
         * la liste noire du client, fournie au moment de la prise
         * hors-ligne elle-même (même champ, même sémantique que
         * `CreateReservationRequest::rules()['blacklist_waiver_reason']`
         * côté guichet en ligne). `null`/vide → si le client rattaché
         * est signalé, la création est refusée par
         * `EnsureGuestNotBlacklistedAction` (rejet typé
         * `BLACKLISTED_GUEST`, jamais une acceptation silencieuse).
         */
        public ?string $blacklist_waiver_reason = null,
        /**
         * Id de l'utilisateur authentifié qui effectue la remontée
         * (le poste/terminal opère sous une session Sanctum réelle —
         * même source que `SyncRoomsController::$actorId`). Porté ici
         * pour alimenter `CreateReservationInput::created_by_user_id`,
         * requis par `EnsureGuestNotBlacklistedAction` pour tracer
         * *qui* a accordé la dérogation (`blacklist_waived_by_user_id`,
         * colonne UUID sans défaut : une chaîne vide y échouerait).
         */
        public ?string $actor_id = null,
    ) {}

    /**
     * @param array<string,mixed> $row
     */
    public static function fromPayload(array $row, ?string $terminalId, ?string $actorId = null): self
    {
        return new self(
            id: $row['id'] ?? null,
            reference: (string) ($row['reference'] ?? ''),
            source: (string) ($row['source'] ?? 'DIRECT'),
            channel: $row['channel'] ?? null,
            guest_id: $row['guest_id'] ?? null,
            guest_full_name: (string) ($row['guest_full_name'] ?? ''),
            guest_email: $row['guest_email'] ?? null,
            guest_phone: $row['guest_phone'] ?? null,
            guest_locale: (string) ($row['guest_locale'] ?? 'fr-FR'),
            guest_country_code: $row['guest_country_code'] ?? null,
            check_in_date: CarbonImmutable::parse((string) $row['check_in_date']),
            check_out_date: CarbonImmutable::parse((string) $row['check_out_date']),
            adults: (int) ($row['adults'] ?? 1),
            children: (int) ($row['children'] ?? 0),
            infants: (int) ($row['infants'] ?? 0),
            room_category_id: $row['room_category_id'] ?? null,
            rate_plan_id: $row['rate_plan_id'] ?? null,
            currency: (string) ($row['currency'] ?? 'EUR'),
            status: (string) ($row['status'] ?? 'DRAFT'),
            special_requests: $row['special_requests'] ?? null,
            metadata: (array) ($row['metadata'] ?? []),
            created_offline: (bool) ($row['created_offline'] ?? true),
            terminal_id: $row['terminal_id'] ?? $terminalId,
            synced_at: isset($row['synced_at']) ? CarbonImmutable::parse((string) $row['synced_at']) : null,
            lamport_seq: (int) ($row['lamport_seq'] ?? 0),
            idempotency_key: $row['idempotency_key'] ?? null,
            blacklist_waiver_reason: $row['blacklist_waiver_reason'] ?? null,
            actor_id: $actorId,
        );
    }
}
