<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Configuration\Actions\ExecuteWorkflowAction;
use App\Domain\Configuration\Actions\TriggerMatchingWorkflowAction;
use App\Domain\Configuration\Models\Executions\WorkflowExecution;
use App\Domain\Configuration\Models\WorkflowStep;
use App\Domain\Configuration\Seeders\DefaultWorkflowSeeder;
use App\Domain\Identity\Models\User;
use App\Domain\Purchasing\Enums\SupplierInvoiceStatus;
use App\Domain\Purchasing\Exceptions\WorkflowStepApprovalNotAuthorizedException;
use App\Domain\Purchasing\Models\SupplierInvoice;
use App\Domain\Support\BaseAction;

/**
 * Chantier 30 — une facture DISPUTED (rapprochement 3-way en écart,
 * voir `ThreeWayMatchAction`) déclenche désormais le workflow
 * « Facture fournisseur en litige » (catalogue par défaut, voir
 * `DefaultWorkflowSeeder`) à la première tentative d'approbation —
 * pas au moment du constat de l'écart lui-même : `ThreeWayMatchAction`
 * lève une exception après avoir posé le statut DISPUTED dans la même
 * transaction, ce qui annule tout ce qui a été écrit avant elle (y
 * compris un déclenchement de workflow qui y aurait été placé) — un
 * défaut préexistant, signalé, hors périmètre de ce lot.
 *
 * Une facture déjà matchée (2-way/3-way) sans écart n'a jamais de
 * workflow associé — comportement inchangé, approbation directe.
 */
final class ApproveSupplierInvoiceAction extends BaseAction
{
    public function __construct(
        private readonly TriggerMatchingWorkflowAction $triggerWorkflow,
        private readonly ExecuteWorkflowAction $executeWorkflow,
    ) {}

    public function execute(string $invoiceId, string $actorUserId): SupplierInvoice
    {
        return $this->transaction(function () use ($invoiceId, $actorUserId): SupplierInvoice {
            /** @var SupplierInvoice $invoice */
            $invoice = SupplierInvoice::findOrFail($invoiceId);
            if (! in_array($invoice->status, [
                SupplierInvoiceStatus::THREE_WAY_MATCHED,
                SupplierInvoiceStatus::TWO_WAY_MATCHED,
                SupplierInvoiceStatus::DISPUTED,
            ], true)) {
                throw new \RuntimeException(
                    "Cannot approve invoice in status {$invoice->status->value}."
                );
            }

            $execution = WorkflowExecution::query()
                ->where('source_entity_type', 'SupplierInvoice')
                ->where('source_entity_id', $invoice->id)
                ->whereIn('status', [WorkflowExecution::STATUS_PENDING, WorkflowExecution::STATUS_RUNNING])
                ->orderByDesc('created_at')
                ->first();

            if ($execution === null && $invoice->status === SupplierInvoiceStatus::DISPUTED) {
                $execution = $this->triggerWorkflow->execute(
                    establishmentId: $invoice->establishment_id,
                    entityType: 'SupplierInvoice',
                    sourceEntityId: $invoice->id,
                    triggerEvent: DefaultWorkflowSeeder::TRIGGER_SUPPLIER_INVOICE_DISPUTED,
                    context: [],
                );
            }

            if ($execution !== null) {
                $step = $execution->currentStep;
                if ($step !== null) {
                    $this->assertActorCanApproveStep($step, $actorUserId, $invoice->establishment_id);

                    $execution = $this->executeWorkflow->approve($execution, $step, $actorUserId);

                    if ($execution->status !== WorkflowExecution::STATUS_COMPLETED) {
                        return $invoice->fresh();
                    }
                }
            }

            $invoice->transitionTo(SupplierInvoiceStatus::APPROVED);
            $invoice->update([
                'approved_by' => $actorUserId,
                'approved_at' => now(),
            ]);

            return $invoice->fresh();
        });
    }

    private function assertActorCanApproveStep(WorkflowStep $step, string $actorUserId, string $establishmentId): void
    {
        if ($step->approver_type !== WorkflowStep::APPROVER_ROLE || $step->approver_id === null) {
            return;
        }

        $user = User::find($actorUserId);
        if ($user === null || ! $user->hasRoleOnEstablishment($step->approver_id, $establishmentId)) {
            throw new WorkflowStepApprovalNotAuthorizedException();
        }
    }
}
