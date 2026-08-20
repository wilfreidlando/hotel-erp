<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Actions\Inputs;

use App\Http\Requests\Api\V1\Maintenance\OpenMaintenanceTicketRequest;

/**
 * Input DTO for opening a maintenance ticket.
 *
 * Chantier 16 — Vague 2 (M16-3 / M2-14) : `is_critical` est posé.
 * Par défaut `false` (panne ordinaire, ex. ampoule grillée) — ne
 * bloque pas la chambre. `true` (sécurité, hygiène) — bloque la
 * chambre à la vente jusqu'à résolution (M16-3).
 */
final readonly class OpenMaintenanceTicketInput
{
    public function __construct(
        public string $room_id,
        public string $opened_by_user_id,
        public string $title,
        public string $description,
        public string $priority,
        public bool $is_critical = false,
        public ?string $category = null,
        public ?string $assigned_to_user_id = null,
        public ?int $lamport_seq = null,
        /**
         * Date de retour prévisionnelle de la chambre bloquée —
         * exigée par `BlockRoomAction` pour le motif `MAINTENANCE`
         * (Vol.1 §Module 2 : « le passage au statut hors service
         * nécessite un motif obligatoire et une date de retour
         * prévisionnelle »). Sans ce champ, tout ticket critique
         * levait `OutOfOrderReasonRequiredException` à l'ouverture —
         * bug pré-existant, jamais couvert par un test HTTP jusqu'au
         * chantier 5, Lot 5. Aucune valeur par défaut inventée ici :
         * exigée à la validation quand `is_critical` est vrai
         * (`OpenMaintenanceTicketRequest`), jamais devinée.
         */
        public ?string $expected_return_date = null,
        /**
         * Id généré côté client (UUIDv7) pour un ticket ouvert
         * hors-ligne, et clé d'idempotence du rejeu (ADR-0049) —
         * distincts d'un second signalement réel du même incident
         * (M16-4 : deux faits, jamais un conflit).
         */
        public ?string $id = null,
        public ?string $idempotency_key = null,
    ) {}

    public static function fromRequest(OpenMaintenanceTicketRequest $request): self
    {
        return new self(
            room_id: (string) $request->validated('room_id'),
            opened_by_user_id: (string) $request->user()->getAuthIdentifier(),
            title: (string) $request->validated('title'),
            description: (string) $request->validated('description'),
            priority: (string) $request->validated('priority', 'NORMAL'),
            is_critical: (bool) $request->validated('is_critical', false),
            category: $request->validated('category'),
            assigned_to_user_id: $request->validated('assigned_to_user_id'),
            lamport_seq: $request->validated('lamport_seq') !== null
                ? (int) $request->validated('lamport_seq')
                : null,
            expected_return_date: $request->validated('expected_return_date'),
            id: $request->validated('id'),
            idempotency_key: $request->validated('idempotency_key'),
        );
    }
}
