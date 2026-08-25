<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Configuration\Actions\TriggerMatchingWorkflowAction;
use App\Domain\Configuration\Seeders\DefaultWorkflowSeeder;
use App\Domain\Purchasing\Actions\Inputs\CreatePurchaseRequestInput;
use App\Domain\Purchasing\Enums\PurchaseRequestStatus;
use App\Domain\Purchasing\Events\PurchaseRequestSubmitted;
use App\Domain\Purchasing\Models\PurchaseRequest;
use App\Domain\Purchasing\Models\PurchaseRequestLine;
use App\Domain\Support\BaseAction;
use App\Support\Sequences\DocumentSequence;
use RuntimeException;

final class CreatePurchaseRequestAction extends BaseAction
{
    public function __construct(
        private readonly TriggerMatchingWorkflowAction $triggerWorkflow,
    ) {}

    public function execute(CreatePurchaseRequestInput $input, string $actorUserId): PurchaseRequest
    {
        return $this->transaction(function () use ($input, $actorUserId): PurchaseRequest {
            if (empty($input->lines)) {
                throw new RuntimeException('Purchase request must have at least one line.');
            }

            $number = DocumentSequence::next(
                'purchase_request',
                $input->establishment_id,
                'PR-'.now()->format('Ymd').'-',
                now()->format('Ymd'),
            );

            // Chantier 30 — trouvé en vérifiant réellement ce chemin
            // (jamais exercé jusqu'ici) : `id` n'est pas listé dans
            // `PurchaseRequest::$fillable` — `create(['id' => ...])`
            // levait `MassAssignmentException` à chaque appel réel.
            // Redondant de toute façon : `HasUuids::newUniqueId()` est
            // déjà surchargée sur ce modèle pour générer un UUIDv7 —
            // Eloquent l'appelle automatiquement à la création.
            $request = PurchaseRequest::create([
                'establishment_id' => $input->establishment_id,
                'number' => $number,
                'department_id' => $input->department_id,
                'status' => PurchaseRequestStatus::PENDING_APPROVAL->value,
                'requested_by' => $actorUserId,
                'currency' => $input->currency,
                'justification' => $input->justification,
                'due_date' => $input->due_date,
                'total_estimated' => 0,
            ]);

            $totalEstimated = 0.0;
            foreach ($input->lines as $line) {
                $qty = (float) $line['quantity'];
                $unit = (float) ($line['estimated_unit_cost'] ?? 0);
                $lineTotal = round($qty * $unit, 2);
                $totalEstimated += $lineTotal;

                PurchaseRequestLine::create([
                    'establishment_id' => $input->establishment_id,
                    'request_id' => $request->id,
                    'stock_item_id' => $line['stock_item_id'] ?? null,
                    'description' => $line['description'],
                    'quantity' => $qty,
                    'unit' => $line['unit'] ?? 'UNIT',
                    'estimated_unit_cost' => $unit,
                    'estimated_total' => $lineTotal,
                    'preferred_supplier_id' => $line['preferred_supplier_id'] ?? null,
                    'notes' => $line['notes'] ?? null,
                ]);
            }

            $request->update(['total_estimated' => round($totalEstimated, 2)]);

            // Chantier 30 — déclenche le workflow d'approbation actif
            // correspondant (catalogue par défaut : validation
            // standard/renforcée selon le montant — voir
            // `DefaultWorkflowSeeder`). Sans workflow actif
            // correspondant (établissement qui les a désactivés),
            // n'a aucun effet — `ApprovePurchaseRequestAction` retombe
            // alors sur l'approbation directe, comportement inchangé.
            $this->triggerWorkflow->execute(
                establishmentId: $input->establishment_id,
                entityType: 'PurchaseRequest',
                sourceEntityId: $request->id,
                triggerEvent: DefaultWorkflowSeeder::TRIGGER_PURCHASE_REQUEST_SUBMITTED,
                context: ['amount' => (float) $request->total_estimated],
            );

            $this->emit(new PurchaseRequestSubmitted($request, $actorUserId));

            return $request->fresh('lines');
        });
    }
}
