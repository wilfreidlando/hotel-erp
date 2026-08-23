<?php

declare(strict_types=1);

namespace App\Listeners\Accounting;

use App\Domain\Accounting\Actions\GenerateInvoiceAccountingAction;
use App\Domain\Billing\Events\InvoiceIssued;

/**
 * M32 — InvoiceIssued → double-entry posting (411/706 + 4457).
 *
 * Sprint C4.3 — auto-posting from the billing module. Idempotent
 * because {@see GenerateInvoiceAccountingAction} checks for an
 * existing entry before inserting.
 *
 * Chantier 10 (23 août 2026) — NOT queued, deliberately. Ce listener
 * déclarait `implements ShouldQueue` avec `queue = 'accounting'`, mais
 * aucun worker de ce dépôt (dev comme prod — `docker-compose.yml` et
 * `docker-compose.local.yml`) n'écoute la queue `accounting`
 * (`--queue=default,notifications,exports`) : chaque facture émise
 * générait un job silencieusement jamais traité, donc **aucune
 * écriture comptable n'a jamais été posée depuis que cette classe
 * existe**. Trouvé en vérifiant le Chantier 10 de bout en bout (première
 * facture réellement émise depuis l'écriture de ce listener). Même
 * défaut, même correctif que {@see \App\Listeners\Inventory\DecrementStockFromPosSaleListener}
 * (ADR-0029 §7 : « aucune perte d'événement acceptable » s'applique
 * identiquement à une écriture comptable manquante) — passage en
 * inline plutôt que rallongement de la liste de queues du worker, pour
 * que l'échec de la pose comptable retombe dans la même transaction
 * que l'émission de facture au lieu de rester un job perdu invisible.
 */
final class PostInvoiceAccountingEntry
{
    public function __construct(
        private readonly GenerateInvoiceAccountingAction $action,
    ) {}

    public function handle(InvoiceIssued $event): void
    {
        $this->action->execute($event);
    }
}