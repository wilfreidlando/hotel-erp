<?php

declare(strict_types=1);

namespace App\Domain\Guest\Events;

use App\Domain\Guest\Models\GuestCorrespondenceCluster;
use App\Domain\Support\DomainEvent;

/**
 * Module 24 — un cluster de correspondance a été proposé
 * automatiquement (D-035 §1). N'accorde aucun droit tant qu'il n'est
 * pas validé par un humain (M24-3).
 *
 * Événement de niveau groupe, pas établissement — `DomainEvent`
 * exige un `establishmentId` (contrat partagé, S2/multi-tenant.md) ;
 * une chaîne vide est la valeur déjà admise ailleurs dans le dépôt
 * pour un contexte sans établissement (voir
 * `DomainEvent::dispatchNow()`).
 */
final class GuestCorrespondenceProposed extends DomainEvent
{
    public function __construct(
        public readonly GuestCorrespondenceCluster $cluster,
    ) {
        parent::__construct('');
    }
}
