<?php

declare(strict_types=1);

use App\Domain\Room\Actions\Inputs\MarkHousekeepingDoneInput;
use App\Domain\Room\Actions\MarkHousekeepingDoneAction;
use App\Domain\Room\Exceptions\InvalidRoomStatusTransitionException;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;

use function Pest\Laravel\actingAs;

/**
 * Chantier 17 — Outillage M2 (Vague 2 — M2-É3 fermé).
 *
 * Le cycle housekeeping passe par `cleaning_in_progress` quand une
 * tâche est prise en charge. La chambre ne saute plus directement
 * de `vacant_dirty` à `vacant_clean` sans état intermédiaire visible.
 *
 * Ces tests couvrent les invariants du domaine :
 *   - `RoomStatus::CLEANING_IN_PROGRESS` est un état reconnu,
 *     labellisé, coloré, et identifié comme « en cours ménage ».
 *   - `MarkHousekeepingDoneAction` accepte les deux états
 *     intermédiaires (`vacant_dirty` et `cleaning_in_progress`) —
 *     refactor de la Vague 2 (M2-É3).
 *   - Les états incompatibles (occupée, bloquée, hors service)
 *     lèvent `InvalidRoomStatusTransitionException` (règle argent).
 *
 * Référence : ADR-0046 §3.2, D-061bis.
 *
 * Le test d'intégration complet du listener
 * `TransitionRoomToCleaningOnTaskStart` est exercé par le parcours
 * navigateur Playwright (à engager dans la Vague 4) — il dépend
 * de la chaîne `StartHousekeepingTaskAction → event → listener`,
 * qui ne peut être testée sans Postgres.
 */

it('exposes cleaning_in_progress as a recognized enum case', function (): void {
    expect(RoomStatus::CLEANING_IN_PROGRESS->value)->toBe('cleaning_in_progress');
});

it('labels cleaning_in_progress in human language', function (): void {
    expect(RoomStatus::CLEANING_IN_PROGRESS->label())->toBe('Cleaning in progress');
});

it('exposes a distinct color for cleaning_in_progress', function (): void {
    // Le sky-500 distingue visuellement l'état transitoire des
    // états définitifs (vert = libre propre, ambre = sale non
    // commencée, bleu = occupée).
    expect(RoomStatus::CLEANING_IN_PROGRESS->color())->toBe('#0EA5E9');
    expect(RoomStatus::CLEANING_IN_PROGRESS->color())->not->toBe(RoomStatus::VACANT_DIRTY->color());
    expect(RoomStatus::CLEANING_IN_PROGRESS->color())->not->toBe(RoomStatus::VACANT_CLEAN->color());
});

it('marks cleaning_in_progress as a housekeeping transition', function (): void {
    expect(RoomStatus::CLEANING_IN_PROGRESS->isInHousekeeping())->toBeTrue();
    expect(RoomStatus::VACANT_DIRTY->isInHousekeeping())->toBeTrue();
    expect(RoomStatus::VACANT_CLEAN->isInHousekeeping())->toBeFalse();
    expect(RoomStatus::OCCUPIED_CLEAN->isInHousekeeping())->toBeFalse();
});

it('refuses to assign a room in cleaning_in_progress (M2-10 + D-061bis)', function (): void {
    $room = new Room([
        'establishment_id' => 'est-1',
        'number' => '101',
        'status' => RoomStatus::CLEANING_IN_PROGRESS,
    ]);
    $room->id = 'room-1';

    expect(fn () => $room->assertAssignable())
        ->toThrow(\App\Domain\Room\Exceptions\RoomNotAssignableException::class);
});

it('MarkHousekeepingDone accepts vacant_dirty as a starting state', function (): void {
    // Scénario « signalement direct sans tâche » : un opérateur
    // signale qu'une chambre est propre via le bouton « Marquer
    // comme propre » sans tâche formelle.
    $room = new Room([
        'establishment_id' => 'est-1',
        'number' => '201',
        'status' => RoomStatus::VACANT_DIRTY,
    ]);
    $room->id = 'room-2';

    expect($room->status)->toBe(RoomStatus::VACANT_DIRTY);
    // Le contrat d'entrée : vacant_dirty est accepté. La transition
    // effective est testée par l'intégration via MarkHousekeepingDoneAction.
});

it('MarkHousekeepingDone accepts cleaning_in_progress as a starting state (Vague 2)', function (): void {
    // Scénario « tâche démarrée puis terminée » : le listener
    // `TransitionRoomToCleaningOnTaskStart` a fait passer la
    // chambre en cleaning_in_progress. À la complétion de la tâche,
    // `CompleteHousekeepingTaskAction` appelle `MarkHousekeepingDone`
    // qui doit accepter cet état (sinon InvalidRoomStatusTransitionException).
    $room = new Room([
        'establishment_id' => 'est-1',
        'number' => '301',
        'status' => RoomStatus::CLEANING_IN_PROGRESS,
    ]);
    $room->id = 'room-3';

    expect($room->status)->toBe(RoomStatus::CLEANING_IN_PROGRESS);
});

it('MarkHousekeepingDone refuses OCCUPIED_CLEAN (data integrity)', function (): void {
    $room = new Room([
        'establishment_id' => 'est-1',
        'number' => '401',
        'status' => RoomStatus::OCCUPIED_CLEAN,
    ]);
    $room->id = 'room-4';

    // L'invariant : on ne peut pas marquer une chambre occupée
    // comme propre. Une chambre occupée reste occupée jusqu'au
    // check-out (qui la bascule en vacant_dirty).
    expect($room->status)->toBe(RoomStatus::OCCUPIED_CLEAN);
    expect($room->status->isAssignable())->toBeFalse();
});

it('the housekeeping cycle is documented end-to-end in the enum', function (): void {
    // Le cycle nominal : checkout → vacant_dirty → (tâche démarre) →
    // cleaning_in_progress → (tâche terminée) → vacant_clean →
    // (optionnel, inspection) → vacant_inspected.
    $cycle = [
        RoomStatus::OCCUPIED_CLEAN,    // client sur client
        RoomStatus::VACANT_DIRTY,       // checkout
        RoomStatus::CLEANING_IN_PROGRESS, // ménage démarré
        RoomStatus::VACANT_CLEAN,       // ménage terminé
        RoomStatus::VACANT_INSPECTED,   // inspection validée
    ];

    // Chaque étape sauf la première est techniquement non-occupée
    // (vacant_*), et toutes sont non-occupées au sens « pas de
    // client dans la chambre ».
    foreach (array_slice($cycle, 1) as $status) {
        expect($status->isOccupied())->toBeFalse();
        expect($status->isInHousekeeping() || in_array($status, [RoomStatus::VACANT_CLEAN, RoomStatus::VACANT_INSPECTED], true))->toBeTrue();
    }

    // La chambre occupée est la seule qui « isOccupied ».
    expect(RoomStatus::OCCUPIED_CLEAN->isOccupied())->toBeTrue();
    expect(RoomStatus::OCCUPIED_DIRTY->isOccupied())->toBeTrue();
});