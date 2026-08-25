<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Seeders;

use App\Domain\Configuration\Models\Currency;
use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Configuration\Models\WorkflowStep;
use App\Domain\Configuration\Models\WorkflowTransition;
use App\Domain\Establishment\Models\Establishment;

/**
 * Chantier 30 — catalogue de workflows par défaut, seedé une fois à
 * la création de chaque établissement (voir
 * `SeedDefaultWorkflowsOnEstablishmentCreated`, sur le même événement
 * `EstablishmentCreated` que `DefaultConfigurationSeeder`).
 *
 * Arbitrage du porteur produit (Chantier 30) : **aucune capacité de
 * création de workflow n'est exposée dans l'API ou l'écran** — un
 * workflow créé librement, sans point d'accroche câblé dans le code
 * métier, ne serait jamais réellement pris en compte. Le catalogue
 * est donc fermé : seedé ici, réglable (seuil, rôle approbateur,
 * actif/inactif) depuis l'écran de configuration, jamais dupliqué ni
 * recréé.
 *
 * Idempotent — même patron que `DefaultConfigurationSeeder`
 * (`updateOrCreate` sur `establishment_id` + `code`) : un réglage déjà
 * ajusté par l'opérateur (seuil, rôle) n'est jamais écrasé par un
 * réappel de ce seeder.
 *
 * `WorkflowDefinition::withoutTenancy()` (pas `::query()`) est
 * nécessaire : ce seeder tourne depuis un listener en file d'attente
 * ou une commande console, sans `TenancyContext` ambiant pour
 * l'établissement traité. Sans ce contournement, le scope tenant de
 * `updateOrCreate` ne retrouve jamais la ligne existante lors d'un
 * réappel — découvert en rejouant le seeder pour rattraper les
 * établissements déjà présents en base à l'ajout de ce chantier
 * (`workflows:backfill-defaults`), qui échouait alors sur une
 * violation de contrainte d'unicité au lieu de mettre à jour.
 *
 * Seuils : la valeur exacte est une décision produit, pas une
 * déduction technique — posée ici comme point de départ raisonnable
 * et explicitement modifiable (fiche M06, Chantier 30), en fonction
 * du nombre de décimales de la devise de l'établissement (une devise
 * sans sous-unité comme le XAF a des montants nominaux ~100x plus
 * élevés qu'une devise à 2 décimales pour un même pouvoir d'achat).
 */
final class DefaultWorkflowSeeder
{
    private const CODE_STANDARD = 'PURCHASE_APPROVAL_STANDARD';
    private const CODE_ESCALATED = 'PURCHASE_APPROVAL_ESCALATED';
    private const CODE_DISPUTED_INVOICE = 'SUPPLIER_INVOICE_DISPUTED';

    public const TRIGGER_PURCHASE_REQUEST_SUBMITTED = 'purchase_request.submitted';
    public const TRIGGER_SUPPLIER_INVOICE_DISPUTED = 'supplier_invoice.disputed';

    public function seed(Establishment $establishment): void
    {
        $threshold = $this->defaultThreshold($establishment);

        $this->seedStandardApproval($establishment, $threshold);
        $this->seedEscalatedApproval($establishment, $threshold);
        $this->seedDisputedInvoiceApproval($establishment);
    }

    private function defaultThreshold(Establishment $establishment): string
    {
        $decimalPlaces = Currency::resolveFor($establishment->id, $establishment->currency)->decimal_places;

        return $decimalPlaces === 0 ? '500000' : '1000';
    }

    private function seedStandardApproval(Establishment $establishment, string $threshold): void
    {
        $workflow = WorkflowDefinition::withoutTenancy()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => self::CODE_STANDARD,
            ],
            [
                'name' => 'Achats — validation standard',
                'entity_type' => 'PurchaseRequest',
                'trigger_event' => self::TRIGGER_PURCHASE_REQUEST_SUBMITTED,
                'description' => 'Une seule validation par le chef de service demandeur, pour les demandes d\'achat sous le seuil de validation renforcée.',
                'status' => WorkflowDefinition::STATUS_ACTIVE,
                'conditions' => [
                    ['field' => 'amount', 'operator' => 'lt', 'value' => (float) $threshold],
                ],
            ],
        );

        WorkflowStep::query()->updateOrCreate(
            ['workflow_definition_id' => $workflow->id, 'step_order' => 1],
            [
                'name' => 'Validation responsable achats',
                'step_type' => WorkflowStep::TYPE_APPROVAL,
                'approver_type' => WorkflowStep::APPROVER_ROLE,
                'approver_id' => 'purchasing_manager',
                'status' => WorkflowStep::STATUS_ACTIVE,
            ],
        );
    }

    private function seedEscalatedApproval(Establishment $establishment, string $threshold): void
    {
        $workflow = WorkflowDefinition::withoutTenancy()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => self::CODE_ESCALATED,
            ],
            [
                'name' => 'Achats — validation renforcée',
                'entity_type' => 'PurchaseRequest',
                'trigger_event' => self::TRIGGER_PURCHASE_REQUEST_SUBMITTED,
                'description' => 'Deux validations en série (chef de service puis direction), pour les demandes d\'achat au-dessus du seuil de validation renforcée.',
                'status' => WorkflowDefinition::STATUS_ACTIVE,
                'conditions' => [
                    ['field' => 'amount', 'operator' => 'gte', 'value' => (float) $threshold],
                ],
            ],
        );

        $step1 = WorkflowStep::query()->updateOrCreate(
            ['workflow_definition_id' => $workflow->id, 'step_order' => 1],
            [
                'name' => 'Validation responsable achats',
                'step_type' => WorkflowStep::TYPE_APPROVAL,
                'approver_type' => WorkflowStep::APPROVER_ROLE,
                'approver_id' => 'purchasing_manager',
                'status' => WorkflowStep::STATUS_ACTIVE,
            ],
        );

        $step2 = WorkflowStep::query()->updateOrCreate(
            ['workflow_definition_id' => $workflow->id, 'step_order' => 2],
            [
                'name' => 'Validation direction',
                'step_type' => WorkflowStep::TYPE_APPROVAL,
                'approver_type' => WorkflowStep::APPROVER_ROLE,
                'approver_id' => 'director',
                'status' => WorkflowStep::STATUS_ACTIVE,
            ],
        );

        WorkflowTransition::query()->firstOrCreate(
            [
                'from_step_id' => $step1->id,
                'to_step_id' => $step2->id,
            ],
            [
                'workflow_definition_id' => $workflow->id,
                'event' => WorkflowTransition::EVENT_APPROVED,
                'transition_type' => WorkflowTransition::TYPE_SEQUENTIAL,
                'status' => WorkflowTransition::STATUS_ACTIVE,
            ],
        );
    }

    private function seedDisputedInvoiceApproval(Establishment $establishment): void
    {
        $workflow = WorkflowDefinition::withoutTenancy()->updateOrCreate(
            [
                'establishment_id' => $establishment->id,
                'code' => self::CODE_DISPUTED_INVOICE,
            ],
            [
                'name' => 'Facture fournisseur en litige',
                'entity_type' => 'SupplierInvoice',
                'trigger_event' => self::TRIGGER_SUPPLIER_INVOICE_DISPUTED,
                'description' => 'Une facture fournisseur qui ne correspond pas à sa commande (rapprochement en écart) passe par une validation du contrôle financier avant d\'être payée.',
                'status' => WorkflowDefinition::STATUS_ACTIVE,
                'conditions' => [],
            ],
        );

        WorkflowStep::query()->updateOrCreate(
            ['workflow_definition_id' => $workflow->id, 'step_order' => 1],
            [
                'name' => 'Validation contrôle financier',
                'step_type' => WorkflowStep::TYPE_APPROVAL,
                'approver_type' => WorkflowStep::APPROVER_ROLE,
                'approver_id' => 'accountant',
                'status' => WorkflowStep::STATUS_ACTIVE,
            ],
        );
    }
}
