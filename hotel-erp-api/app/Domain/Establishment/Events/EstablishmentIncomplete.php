<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Events;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\DomainEvent;

/**
 * Chantier 16 — Outillage M1 (M1-12 : devise + taxes à la création).
 *
 * Émis quand un établissement est créé **sans** la devise ou les
 * taxes locales. Informatif, non bloquant : la création aboutit en
 * `STATUS_DRAFT`, l'opérateur corrige ensuite. L'événement permet
 * au tableau de bord UI de signaler le pré-requis manquant sans
 * avoir à refaire une requête.
 *
 * Référence : M1-12, ADR-0043 §3.1, D-061 implicite.
 */
final class EstablishmentIncomplete extends DomainEvent
{
    public function __construct(
        public readonly Establishment $establishment,
        /** Liste des pré-requis manquants : ['currency'], ['tax_id'], etc. */
        public readonly array $missingRequirements,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
