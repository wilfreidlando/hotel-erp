<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Models\Executions\WorkflowExecution;
use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Support\BaseAction;

/**
 * Chantier 30 — point d'entrée générique pour qu'un domaine métier
 * déclenche l'évaluation des workflows actifs de l'établissement,
 * sans connaître les détails internes du moteur (`WorkflowStep`,
 * `WorkflowTransition`, la logique de correspondance de conditions).
 *
 * Un domaine appelant (Achats aujourd'hui, potentiellement d'autres
 * demain) fournit le type d'entité concerné, l'événement déclencheur,
 * l'identifiant de l'entité source et un contexte (ex. `['amount' =>
 * ...]`) — cette Action trouve, parmi les workflows actifs de
 * l'établissement pour ce couple (entity_type, trigger_event), celui
 * dont les conditions de définition correspondent, et l'exécute.
 *
 * Plusieurs workflows peuvent partager le même (entity_type,
 * trigger_event) avec des conditions mutuellement exclusives (ex.
 * seuil bas / seuil haut du catalogue Achats seedé) — le premier qui
 * matche est exécuté ; les suivants sont ignorés (conçus pour ne
 * jamais se chevaucher).
 *
 * Aucune capacité de création de workflow n'est exposée ici ni
 * ailleurs dans l'API — seul un catalogue seedé à la création de
 * l'établissement (`DefaultWorkflowSeeder`) existe, réglable mais
 * jamais dupliquable (arbitrage du porteur produit, Chantier 30) :
 * un workflow créé sans point d'accroche câblé dans le code métier
 * ne serait jamais réellement pris en compte.
 */
final class TriggerMatchingWorkflowAction extends BaseAction
{
    public function __construct(
        private readonly EvaluateWorkflowAction $evaluator,
        private readonly ExecuteWorkflowAction $executor,
    ) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function execute(
        string $establishmentId,
        string $entityType,
        string $sourceEntityId,
        string $triggerEvent,
        array $context = [],
    ): ?WorkflowExecution {
        $candidates = WorkflowDefinition::query()
            ->where('establishment_id', $establishmentId)
            ->where('entity_type', $entityType)
            ->where('trigger_event', $triggerEvent)
            ->where('status', WorkflowDefinition::STATUS_ACTIVE)
            ->get();

        foreach ($candidates as $workflow) {
            $matchedStep = $this->evaluator->execute($workflow, $context);
            if ($matchedStep !== null) {
                return $this->executor->execute($workflow, $entityType, $sourceEntityId, $triggerEvent, $context);
            }
        }

        return null;
    }
}
