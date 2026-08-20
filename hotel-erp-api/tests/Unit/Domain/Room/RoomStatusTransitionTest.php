<?php

declare(strict_types=1);

use App\Domain\Room\Exceptions\RoomNotSellableException;
use App\Domain\Room\Models\BlockReason;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Room\Models\RoomStatusTransition;
use App\Domain\Room\Models\RoomStatusTransitionKind;

/**
 * M2/M3 — Tests de la classification des transitions et de la
 * signalétique de vendabilité.
 *
 * La classification est une constante du domaine (enum PHP), pas une
 * configuration par tenant. Les cas testés sont la matrice de
 * référence — la même pour tout établissement.
 */
it('M2-É4 — noop (vers le même statut) est toujours habituel', function (): void {
    expect(RoomStatusTransition::classify(RoomStatus::VACANT_CLEAN, RoomStatus::VACANT_CLEAN))
        ->toBe(RoomStatusTransitionKind::HABITUAL);
    expect(RoomStatusTransition::classify(RoomStatus::OCCUPIED_DIRTY, RoomStatus::OCCUPIED_DIRTY))
        ->toBe(RoomStatusTransitionKind::HABITUAL);
});

it('M2-É4 — cycle de vie normal est habituel', function (): void {
    // Ménage
    expect(RoomStatusTransition::classify(RoomStatus::VACANT_CLEAN, RoomStatus::VACANT_DIRTY))
        ->toBe(RoomStatusTransitionKind::HABITUAL);
    expect(RoomStatusTransition::classify(RoomStatus::VACANT_DIRTY, RoomStatus::CLEANING_IN_PROGRESS))
        ->toBe(RoomStatusTransitionKind::HABITUAL);
    expect(RoomStatusTransition::classify(RoomStatus::CLEANING_IN_PROGRESS, RoomStatus::VACANT_CLEAN))
        ->toBe(RoomStatusTransitionKind::HABITUAL);
    expect(RoomStatusTransition::classify(RoomStatus::CLEANING_IN_PROGRESS, RoomStatus::VACANT_INSPECTED))
        ->toBe(RoomStatusTransitionKind::HABITUAL);
    expect(RoomStatusTransition::classify(RoomStatus::VACANT_CLEAN, RoomStatus::VACANT_INSPECTED))
        ->toBe(RoomStatusTransitionKind::HABITUAL);

    // Check-in
    expect(RoomStatusTransition::classify(RoomStatus::VACANT_CLEAN, RoomStatus::OCCUPIED_CLEAN))
        ->toBe(RoomStatusTransitionKind::HABITUAL);

    // Check-out
    expect(RoomStatusTransition::classify(RoomStatus::OCCUPIED_CLEAN, RoomStatus::VACANT_DIRTY))
        ->toBe(RoomStatusTransitionKind::HABITUAL);
});

it('M2-É4 — saut de cycle de vie est inhabituel (autorisé mais tracé)', function (): void {
    // Check-in sans ménage
    expect(RoomStatusTransition::classify(RoomStatus::VACANT_DIRTY, RoomStatus::OCCUPIED_CLEAN))
        ->toBe(RoomStatusTransitionKind::UNUSUAL);
    expect(RoomStatusTransition::classify(RoomStatus::CLEANING_IN_PROGRESS, RoomStatus::OCCUPIED_CLEAN))
        ->toBe(RoomStatusTransitionKind::UNUSUAL);

    // Occupée → vacant_clean sans passer par sale
    expect(RoomStatusTransition::classify(RoomStatus::OCCUPIED_CLEAN, RoomStatus::VACANT_CLEAN))
        ->toBe(RoomStatusTransitionKind::UNUSUAL);

    // Sortie client vers hors service sans check-out
    expect(RoomStatusTransition::classify(RoomStatus::OCCUPIED_CLEAN, RoomStatus::OUT_OF_SERVICE))
        ->toBe(RoomStatusTransitionKind::UNUSUAL);

    // Désaffectation
    expect(RoomStatusTransition::classify(RoomStatus::OUT_OF_ORDER, RoomStatus::VACANT_CLEAN))
        ->toBe(RoomStatusTransitionKind::UNUSUAL);
});

it('M2-É4 — toute transition non listée est implicitement habituelle (défaut permissif)', function (): void {
    // occupied_dirty → vacant_clean n'est pas listé → habituelle par défaut
    // (peu importe, le système ne bloque pas — il trace seulement les inhabituelles).
    expect(RoomStatusTransition::classify(RoomStatus::OCCUPIED_DIRTY, RoomStatus::VACANT_CLEAN))
        ->toBe(RoomStatusTransitionKind::HABITUAL);
});

it('M2-É4 — bloque et hors-service suivent les transitions habituelles', function (): void {
    // Blocage depuis n'importe quel état vacant
    expect(RoomStatusTransition::classify(RoomStatus::VACANT_CLEAN, RoomStatus::BLOCKED))
        ->toBe(RoomStatusTransitionKind::HABITUAL);
    expect(RoomStatusTransition::classify(RoomStatus::VACANT_INSPECTED, RoomStatus::BLOCKED))
        ->toBe(RoomStatusTransitionKind::HABITUAL);

    // Débloquage
    expect(RoomStatusTransition::classify(RoomStatus::BLOCKED, RoomStatus::VACANT_CLEAN))
        ->toBe(RoomStatusTransitionKind::HABITUAL);

    // Out of service depuis vacant
    expect(RoomStatusTransition::classify(RoomStatus::VACANT_CLEAN, RoomStatus::OUT_OF_SERVICE))
        ->toBe(RoomStatusTransitionKind::HABITUAL);
    expect(RoomStatusTransition::classify(RoomStatus::OUT_OF_SERVICE, RoomStatus::VACANT_CLEAN))
        ->toBe(RoomStatusTransitionKind::HABITUAL);
});

it('M2-É5 — Room::isTemporarilyUnavailable vs isPermanentlyUnavailable', function (): void {
    $setStatus = function (Room $room, RoomStatus $status): void {
        $room->setRawAttributes(['status' => $status->value], true);
    };

    // Temporaire : OUT_OF_SERVICE + BLOCKED
    $r1 = new Room;
    $setStatus($r1, RoomStatus::OUT_OF_SERVICE);
    expect($r1->isTemporarilyUnavailable())->toBeTrue();
    expect($r1->isPermanentlyUnavailable())->toBeFalse();

    $r2 = new Room;
    $setStatus($r2, RoomStatus::BLOCKED);
    expect($r2->isTemporarilyUnavailable())->toBeTrue();
    expect($r2->isPermanentlyUnavailable())->toBeFalse();

    // Permanent : OUT_OF_ORDER
    $r3 = new Room;
    $setStatus($r3, RoomStatus::OUT_OF_ORDER);
    expect($r3->isTemporarilyUnavailable())->toBeFalse();
    expect($r3->isPermanentlyUnavailable())->toBeTrue();

    // Cycle normal : aucun
    $r4 = new Room;
    $setStatus($r4, RoomStatus::VACANT_CLEAN);
    expect($r4->isTemporarilyUnavailable())->toBeFalse();
    expect($r4->isPermanentlyUnavailable())->toBeFalse();

    $r5 = new Room;
    $setStatus($r5, RoomStatus::OCCUPIED_CLEAN);
    expect($r5->isTemporarilyUnavailable())->toBeFalse();
    expect($r5->isPermanentlyUnavailable())->toBeFalse();
});

it('M2-É5 — OUT_OF_SERVICE vs OUT_OF_ORDER : sémantique métier', function (): void {
    // OUT_OF_SERVICE : chambre temporairement inutilisable mais toujours
    // comptée dans le parc. Pannes courtes, maintenance légère.
    // Impact BI : reste au dénominateur du taux d'occupation (avec flag).

    // OUT_OF_ORDER : chambre retirée de l'inventaire vendable.
    // Travaux de longue durée, désaffectation. Sort du calcul.
    $outOfService = RoomStatus::OUT_OF_SERVICE;
    $outOfOrder = RoomStatus::OUT_OF_ORDER;

    expect($outOfService->label())->toBe('Out of Service');
    expect($outOfOrder->label())->toBe('Out of Order');

    expect($outOfService->color())->toBe('#6B7280'); // gray (temporary)
    expect($outOfOrder->color())->toBe('#1F2937'); // dark gray (permanent)

    expect($outOfService->isAssignable())->toBeFalse();
    expect($outOfOrder->isAssignable())->toBeFalse();
});

it('M2-É6 — la mise hors service exige un motif et une date de retour', function (): void {
    // BlockReason::requiresReturnDate() couvre la règle M2-12.
    expect(BlockReason::MAINTENANCE->requiresReturnDate())->toBeTrue();
    expect(BlockReason::RENOVATION->requiresReturnDate())->toBeTrue();
    expect(BlockReason::OUT_OF_ORDER->requiresReturnDate())->toBeTrue();

    // Les autres raisons (VIP, deep cleaning, other) sont des blocages
    // à court terme — pas de date de retour obligatoire.
    expect(BlockReason::VIP_RESERVATION->requiresReturnDate())->toBeFalse();
    expect(BlockReason::DEEP_CLEANING->requiresReturnDate())->toBeFalse();
    expect(BlockReason::OTHER->requiresReturnDate())->toBeFalse();
});

it('M3-É1 — Room::isWithoutCategory détecte les chambres sans catégorie', function (): void {
    $room = new Room;
    expect($room->isWithoutCategory())->toBeTrue();

    $room->setRawAttributes(['room_category_id' => 'some-uuid'], true);
    expect($room->isWithoutCategory())->toBeFalse();
});

it('M3-É1 — Room::isSellable exige statut attribuable ET catégorie assignée', function (): void {
    // Cas 1 : statut OK, pas de catégorie → invendable
    $r1 = new Room;
    $r1->setRawAttributes(['status' => RoomStatus::VACANT_CLEAN->value], true);
    expect($r1->isSellable())->toBeFalse();

    // Cas 2 : pas de statut, pas de catégorie → invendable
    $r2 = new Room;
    $r2->setRawAttributes(['status' => RoomStatus::OUT_OF_SERVICE->value], true);
    expect($r2->isSellable())->toBeFalse();

    // Cas 3 : statut OK, catégorie OK → vendable
    $r3 = new Room;
    $r3->setRawAttributes([
        'status' => RoomStatus::VACANT_CLEAN->value,
        'room_category_id' => 'cat-uuid',
    ], true);
    expect($r3->isSellable())->toBeTrue();

    // Cas 4 : statut OK, catégorie OK, mais statut non attribuable
    $r4 = new Room;
    $r4->setRawAttributes([
        'status' => RoomStatus::VACANT_DIRTY->value,
        'room_category_id' => 'cat-uuid',
    ], true);
    expect($r4->isSellable())->toBeFalse();
});

it('M3-É1 — assertSellable lève RoomNotSellableException si pas de catégorie', function (): void {
    $room = new Room;
    $room->setRawAttributes(['status' => RoomStatus::VACANT_CLEAN->value], true);

    expect(fn () => $room->assertSellable())
        ->toThrow(RoomNotSellableException::class);
});

it('M3-É1 — le motif de RoomNotSellableException distingue statut et catégorie', function (): void {
    // Cas 1 : pas de catégorie uniquement
    $r1 = new Room;
    $r1->setRawAttributes(['status' => RoomStatus::VACANT_CLEAN->value], true);
    try {
        $r1->assertSellable();
    } catch (RoomNotSellableException $e) {
        expect($e->isWithoutCategory)->toBeTrue();
        expect($e->getMessage())->toContain('aucune catégorie M3 assignée');
    }

    // Cas 2 : statut non attribuable + pas de catégorie
    $r2 = new Room;
    $r2->setRawAttributes(['status' => RoomStatus::OCCUPIED_DIRTY->value], true);
    try {
        $r2->assertSellable();
    } catch (RoomNotSellableException $e) {
        expect($e->isWithoutCategory)->toBeTrue();
        expect($e->getMessage())->toContain('non attribuable');
        expect($e->getMessage())->toContain('aucune catégorie M3 assignée');
    }
});

it('M3-É1 — assertSellable ne lève rien quand la chambre est vendable', function (): void {
    $room = new Room;
    $room->setRawAttributes([
        'status' => RoomStatus::VACANT_CLEAN->value,
        'room_category_id' => 'cat-uuid',
    ], true);

    expect($room->assertSellable())->toBe($room);
});
