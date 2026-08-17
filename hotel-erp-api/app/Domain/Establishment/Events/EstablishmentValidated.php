<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Events;

use App\Domain\Support\DomainEvent;

/**
 * SA-É2 (SA-10, SA-11) — le Super administrateur a approuvé un
 * établissement en attente. Il retombe sur la règle SA-13 (devise et
 * taxes définies → `active`, sinon `draft`) — la validation éditeur
 * ne vaut pas mise en exploitation.
 *
 * Listeners (typique) : notifier le groupe.
 *
 * Champs scalaires plutôt que le modèle `Establishment` complet :
 * `DomainEvent` porte `SerializesModels`, qui re-requête tout modèle
 * Eloquent sérialisé à la désérialisation d'un listener `ShouldQueue`
 * — un worker de queue n'a ni contexte établissement/groupe ni
 * `app.bypass_rls`, la RLS bloque alors silencieusement la
 * reconstruction et fait échouer le job (`ModelNotFoundException`,
 * constaté en vérification navigateur le 11 août 2026).
 */
final class EstablishmentValidated extends DomainEvent
{
    public function __construct(
        string $establishmentId,
        public readonly string $establishmentName,
        public readonly string $groupId,
        public readonly string $validatedByUserId,
    ) {
        parent::__construct($establishmentId);
    }
}
