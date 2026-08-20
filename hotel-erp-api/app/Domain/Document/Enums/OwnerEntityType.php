<?php

declare(strict_types=1);

namespace App\Domain\Document\Enums;

/**
 * Entité à laquelle un document est rattaché (M39-1).
 *
 * Enum fermé. Toute ouverture à un nouveau type d'entité passe par une
 * décision D-NNN et une migration `ALTER TABLE ... DROP CONSTRAINT +
 * ADD CONSTRAINT` (cf. ADR-0051, M39-1).
 */
enum OwnerEntityType: string
{
    case GUEST = 'guest';
    case STAY = 'stay';
    case INVOICE = 'invoice';
    case EMPLOYEE = 'employee';
    case VENDOR = 'vendor';
    case CONTRACT = 'contract';
    case ESTABLISHMENT = 'establishment';

    /**
     * Liste des valeurs acceptées par la contrainte CHECK PostgreSQL.
     *
     * @return list<string>
     */
    public static function databaseValues(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
