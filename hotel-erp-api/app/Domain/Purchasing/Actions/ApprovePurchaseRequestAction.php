<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Configuration\Actions\ExecuteWorkflowAction;
use App\Domain\Configuration\Models\Executions\WorkflowExecution;
use App\Domain\Configuration\Models\WorkflowStep;
use App\Domain\Identity\Models\User;
use App\Domain\Purchasing\Enums\PurchaseRequestStatus;
use App\Domain\Purchasing\Events\PurchaseRequestApproved;
use App\Domain\Purchasing\Exceptions\WorkflowStepApprovalNotAuthorizedException;
use App\Domain\Purchasing\Models\PurchaseRequest;
use App\Domain\Support\BaseAction;

/**
 * Chantier 30 — jusqu'ici, cette Action approuvait toute demande
 * PENDING_APPROVAL sans jamais consulter de seuil ni de circuit
 * d'approbation, quel que soit le montant. Consulte désormais
 * `WorkflowExecution` : si un workflow actif a été déclenché à la
 * création de la demande (voir `CreatePurchaseRequestAction` +
 * `DefaultWorkflowSeeder`), l'appelant doit porter le rôle attendu
 * par l'étape courante, et l'approbation avance le circuit au lieu de
 * transitionner directement la demande. La demande ne passe APPROVED
 * que lorsque le circuit atteint son terme (COMPLETED). Sans
 * workflow actif correspondant, comportement inchangé —
 * rétrocompatible.
 */
final class ApprovePurchaseRequestAction extends BaseAction
{
    public function __construct(
        private readonly ExecuteWorkflowAction $executeWorkflow,
    ) {}

    public function execute(string $requestId, string $actorUserId): PurchaseRequest
    {
        return $this->transaction(function () use ($requestId, $actorUserId): PurchaseRequest {
            /** @var PurchaseRequest $request */
            $request = PurchaseRequest::findOrFail($requestId);
            if ($request->status !== PurchaseRequestStatus::PENDING_APPROVAL) {
                throw new \RuntimeException(
                    "Cannot approve request in status {$request->status->value}.",
                );
            }

            $execution = WorkflowExecution::query()
                ->where('source_entity_type', 'PurchaseRequest')
                ->where('source_entity_id', $request->id)
                ->whereIn('status', [WorkflowExecution::STATUS_PENDING, WorkflowExecution::STATUS_RUNNING])
                ->orderByDesc('created_at')
                ->first();

            if ($execution !== null) {
                $step = $execution->currentStep;
                if ($step !== null) {
                    $this->assertActorCanApproveStep($step, $actorUserId, $request->establishment_id);

                    $execution = $this->executeWorkflow->approve($execution, $step, $actorUserId);

                    if ($execution->status !== WorkflowExecution::STATUS_COMPLETED) {
                        // Encore une étape à venir — la demande reste
                        // PENDING_APPROVAL, l'approbation de cet
                        // approbateur est tracée par le moteur
                        // (WorkflowStepLog), pas encore par la demande
                        // elle-même.
                        return $request->fresh();
                    }
                }
            }

            $request->transitionTo(PurchaseRequestStatus::APPROVED);
            $request->update([
                'approved_by' => $actorUserId,
                'approved_at' => now(),
            ]);
            $this->emit(new PurchaseRequestApproved($request, $actorUserId));

            return $request->fresh();
        });
    }

    private function assertActorCanApproveStep(WorkflowStep $step, string $actorUserId, string $establishmentId): void
    {
        if ($step->approver_type !== WorkflowStep::APPROVER_ROLE || $step->approver_id === null) {
            // Type d'approbateur non résolu par un rôle catalogue
            // (ex. APPROVER_USER/APPROVER_SPECIFIC) — hors périmètre
            // de ce lot, laisse passer plutôt que de bloquer sans
            // mécanisme de résolution défini.
            return;
        }

        $user = User::find($actorUserId);
        if ($user === null || ! $user->hasRoleOnEstablishment($step->approver_id, $establishmentId)) {
            throw new WorkflowStepApprovalNotAuthorizedException();
        }
    }
}
