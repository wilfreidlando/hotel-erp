<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Actions;

use App\Domain\Maintenance\Actions\Inputs\OpenMaintenanceTicketInput;
use App\Domain\Maintenance\Events\MaintenanceTicketOpened;
use App\Domain\Maintenance\Models\MaintenancePriority;
use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Domain\Maintenance\Models\MaintenanceTicketStatus;
use App\Domain\Room\Actions\Inputs\BlockRoomInput;
use App\Domain\Room\Actions\BlockRoomAction;
use App\Domain\Room\Models\BlockReason;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Support\BaseAction;

/**
 * Vol.1 §Module 16 — Open a maintenance ticket.
 *
 * Side effect: sets the room to BLOCKED via BlockRoomAction,
 * reusing the existing LWW + audit trail. This means the room's
 * `blocked_reason` column will be 'MAINTENANCE'.
 *
 * Idempotency: if the room already has an open maintenance ticket,
 * the new ticket is still created (multiple concurrent issues can
 * exist) but the room status is left untouched.
 */
final class OpenMaintenanceTicketAction extends BaseAction
{
    public function __construct(
        private readonly BlockRoomAction $blockRoomAction,
    ) {}

    public function execute(OpenMaintenanceTicketInput $input): MaintenanceTicket
    {
        return $this->transaction(function () use ($input): MaintenanceTicket {
            $room = Room::findOrFail($input->room_id);

            $establishmentId = $room->establishment_id;

            // Chantier 5, Lot 5 (ADR-0049) — une remontée hors-ligne
            // rejouée après coupure doit retrouver le même ticket,
            // jamais en créer un second (M16-4 réserve « deux faits »
            // à deux signalements réellement distincts, pas à un
            // rejeu de la même tentative). Vérifie d'abord l'id
            // client, puis la clé d'idempotence.
            if ($input->id !== null) {
                $existing = MaintenanceTicket::find($input->id);
                if ($existing !== null) {
                    return $existing;
                }
            } elseif ($input->idempotency_key !== null) {
                $existing = MaintenanceTicket::query()
                    ->where('establishment_id', $establishmentId)
                    ->where('idempotency_key', $input->idempotency_key)
                    ->first();
                if ($existing !== null) {
                    return $existing;
                }
            }

            $ticket = MaintenanceTicket::create([
                ...($input->id !== null ? ['id' => $input->id] : []),
                'idempotency_key' => $input->idempotency_key,
                'room_id' => $room->id,
                'establishment_id' => $establishmentId,
                'status' => MaintenanceTicketStatus::OPEN->value,
                'priority' => MaintenancePriority::tryFrom($input->priority)?->value
                    ?? MaintenancePriority::NORMAL->value,
                'is_critical' => $input->is_critical,
                'category' => $input->category,
                'title' => $input->title,
                'description' => $input->description,
                'opened_by_user_id' => $input->opened_by_user_id,
                'assigned_to_user_id' => $input->assigned_to_user_id,
                'opened_at' => now(),
            ]);

            // Chantier 16 — Vague 2 (M16-3 / M2-14) : seule une
            // panne **critique** (sécurité, hygiène) bloque la chambre
            // à la vente. Une panne ordinaire (LOW/NORMAL/HIGH/URGENT
            // mais non critique — ex. ampoule grillée, télécommande
            // HS) n'empêche pas la chambre d'être attribuée. La
            // signalétique reste : le ticket est créé, le ticket
            // existe, le ticket a une priorité — il est juste
            // qualifié comme non-bloquant.
            //
            // Skip si la chambre est déjà bloquée (par un autre
            // ticket ou manuellement) — un ticket supplémentaire ne
            // doit pas écraser le motif de blocage existant.
            if ($ticket->is_critical && ! $room->status->isBlocked()) {
                $this->blockRoomAction->execute($room, new BlockRoomInput(
                    blocked_status: RoomStatus::BLOCKED,
                    block_reason: BlockReason::MAINTENANCE,
                    actor_id: $input->opened_by_user_id,
                    terminal_id: null,
                    reason_note: 'Ticket #' . substr($ticket->id, 0, 8) . ' — ' . $input->title,
                    blocked_until: $input->expected_return_date !== null
                        ? new \DateTimeImmutable($input->expected_return_date)
                        : null,
                    // `$input->lamport_seq` porte la valeur qu'un
                    // terminal hors-ligne a localement suivie — sans
                    // elle (déclaration en ligne, cas normal),
                    // l'ancien code retombait sur `0`, toujours plus
                    // ancien que la valeur réelle de la chambre :
                    // `BlockRoomAction` rejetait alors CHAQUE blocage
                    // en ligne comme un conflit LWW périmé (chantier
                    // 5, Lot 5 — bug pré-existant, jamais couvert par
                    // un test HTTP). `+1` plutôt que la valeur brute :
                    // `$room` vient d'être relu dans la même
                    // transaction, cette écriture synchrone connaît
                    // forcément la valeur courante — sa prétention
                    // légitime est « la suivante », pas « l'actuelle »
                    // (qui retomberait sur le départage par horodatage
                    // à la seconde près de `Room::isNewerThan()`,
                    // ambigu quand deux écritures se suivent dans la
                    // même seconde). La valeur réellement persistée
                    // reste allouée par `LamportClock::next()` à
                    // l'intérieur de `BlockRoomAction` — ceci ne sert
                    // qu'à passer la porte anti-péremption.
                    lamport_seq: $input->lamport_seq ?? $room->lamport_seq + 1,
                ));
            }

            $this->emit(new MaintenanceTicketOpened(
                ticket: $ticket->fresh(),
                actorId: $input->opened_by_user_id,
            ));

            return $ticket->fresh();
        });
    }
}
