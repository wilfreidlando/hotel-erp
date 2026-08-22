<?php

declare(strict_types=1);

namespace App\Listeners\Guest;

use App\Domain\Guest\Actions\ProposeGuestCorrespondenceAction;
use App\Domain\Guest\Events\GuestCreated;

/**
 * Module 24 — annuaire de correspondance (D-009, D-035). Déclenché à
 * la création d'un client : cherche une correspondance parmi les
 * fiches des autres établissements du même groupe, propose un
 * cluster si un critère fort ou combiné correspond.
 *
 * Ne se déclenche **pas** sur une modification de fiche existante
 * (email/téléphone changés après coup) dans ce lot — signalé comme
 * limite assumée, à traiter dans un chantier de fusion ultérieur.
 */
final class ProposeCorrespondenceOnGuestCreated
{
    public function __construct(
        private readonly ProposeGuestCorrespondenceAction $propose,
    ) {}

    public function handle(GuestCreated $event): void
    {
        $this->propose->execute($event->guest);
    }
}
