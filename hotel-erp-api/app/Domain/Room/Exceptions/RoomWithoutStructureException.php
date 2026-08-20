<?php

declare(strict_types=1);

namespace App\Domain\Room\Exceptions;

use App\Domain\Support\DomainException;
use Throwable;

/**
 * Chantier 16 — Outillage M1 (M1-7 : la structure physique précède
 * les chambres).
 *
 * Levée par `CreateRoomAction` quand une chambre est créée sans
 * rattachement à un bâtiment et un étage — c'est-à-dire sans
 * appartenance à la structure physique de l'établissement.
 *
 * Référence : M1-7 (`docs/01-metier/modules/M01-etablissements.md`),
 * ADR-0043 §3.1.
 *
 * Code HTTP : 422 (validation métier).
 */
final class RoomWithoutStructureException extends DomainException
{
    public function __construct(
        string $message = 'Une chambre doit être rattachée à un bâtiment et un étage avant d\'être créée.',
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            userMessage: $message,
            code: 'room_without_structure',
            httpStatus: 422,
            previous: $previous,
        );
    }
}
