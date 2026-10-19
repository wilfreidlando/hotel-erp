"use client";

/**
 * Chantier 30 — remplace l'ancien `WorkflowsTab` (bouton « Nouveau
 * workflow » qui n'ouvrait rien, écran de lecture cassé — voir
 * M6-É13). Catalogue FERMÉ : trois workflows d'approbation Achats
 * seedés à la création de l'établissement (`DefaultWorkflowSeeder`,
 * backend), jamais créés ni supprimés depuis cet écran — un workflow
 * sans point d'accroche câblé dans le code métier ne serait jamais
 * réellement pris en compte (arbitrage du porteur produit).
 *
 * Réglable : le seuil de montant (workflows conditionnés par un
 * montant), le rôle qui approuve chaque étape, et l'activation.
 */

import * as React from "react";
import { Info } from "lucide-react";
import {
  Card,
  CardContent,
  Badge,
  PageSpinner,
  PageError,
  Select,
  Input,
  Field,
  Switch,
} from "@/presentation/primitives";
import { Tooltip } from "@/presentation/primitives/tooltip";
import {
  useApprovalWorkflows,
  useUpdateWorkflowConditions,
  useUpdateWorkflowStatus,
  useUpdateWorkflowStep,
} from "@/features/configuration/hooks";
import { useEstablishmentRoles } from "@/features/identity/role-hooks";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { Workflow, WorkflowStep } from "@hotel-erp/domain-types";

export function ApprovalWorkflowsTab() {
  const { data, isLoading, error } = useApprovalWorkflows();
  const workflows = data ?? [];

  return (
    <div className="space-y-6">
      <div className="mb-4 flex items-center gap-2">
        <h3 className="font-display text-xl text-ink-900">Circuits d'approbation</h3>
        <Tooltip description="Ces circuits d'approbation sont fournis avec votre établissement et couvrent les achats. Vous pouvez régler le seuil de montant, qui doit approuver chaque étape, et les activer ou les désactiver — mais pas en créer de nouveaux : chacun est directement branché sur le comportement réel des Actions (cf. M6 / M33).">
          <span
            className="inline-flex h-5 w-5 cursor-help items-center justify-center rounded-full bg-ink-100 text-[11px] font-normal text-ink-600"
            aria-label="À propos de « Circuits d'approbation »"
          >
            ?
          </span>
        </Tooltip>
      </div>
      <Card>
        <CardContent className="flex items-start gap-3 p-4 text-sm text-ink-600">
          <Info className="mt-0.5 h-4 w-4 shrink-0 text-gold-600" />
          <p>
            Ces circuits d&apos;approbation sont fournis avec votre
            établissement et couvrent les achats. Vous pouvez régler le
            seuil de montant, qui doit approuver chaque étape, et les
            activer ou les désactiver — mais pas en créer de nouveaux :
            chacun est directement branché sur le comportement réel des
            demandes d&apos;achat et des factures.
          </p>
        </CardContent>
      </Card>

      {isLoading && <PageSpinner />}
      {error && <PageError kind="load" description={friendlyApiMessage(error)} />}

      {!isLoading && workflows.map((w) => <WorkflowCard key={w.id} workflow={w} />)}
    </div>
  );
}

function WorkflowCard({ workflow }: { workflow: Workflow }) {
  const fx = useCurrencyConversion();
  const updateConditions = useUpdateWorkflowConditions();
  const updateStatus = useUpdateWorkflowStatus();

  const amountCondition = workflow.conditions?.find((c) => c.field === "amount") ?? null;
  const [threshold, setThreshold] = React.useState(
    amountCondition ? String(amountCondition.value) : "",
  );

  React.useEffect(() => {
    setThreshold(amountCondition ? String(amountCondition.value) : "");
  }, [amountCondition?.value]);

  const isActive = workflow.status === "active";

  const saveThreshold = () => {
    if (!amountCondition) return;
    const value = Number(threshold);
    if (!Number.isFinite(value) || value < 0) return;
    updateConditions.mutate({
      id: workflow.id,
      input: {
        conditions: [{ ...amountCondition, value }],
      },
    });
  };

  return (
    <Card>
      <CardContent className="space-y-4 p-6">
        <div className="flex items-start justify-between gap-4">
          <div>
            <h3 className="font-display text-lg text-ink-900">{workflow.name}</h3>
            {workflow.description && (
              <p className="mt-1 text-sm text-ink-500">{workflow.description}</p>
            )}
          </div>
          <div className="flex shrink-0 items-center gap-2">
            <Tooltip description="Un circuit désactivé n'a plus aucun effet : les demandes concernées sont approuvées directement, sans passer par cette étape.">
              <Badge variant={isActive ? "success" : "muted"}>
                {isActive ? "Actif" : "Inactif"}
              </Badge>
            </Tooltip>
            <Switch
              checked={isActive}
              onChange={(checked) =>
                updateStatus.mutate({
                  id: workflow.id,
                  input: { status: checked ? "active" : "archived" },
                })
              }
            />
          </div>
        </div>

        {amountCondition && (
          <Field
            label="Seuil de déclenchement"
            hint={`Montant en ${fx.base} à partir duquel (ou en dessous duquel) ce circuit s'applique.`}
          >
            <div className="flex items-center gap-2">
              <Input
                type="number"
                min={0}
                value={threshold}
                onChange={(e) => setThreshold(e.target.value)}
                onBlur={saveThreshold}
                className="max-w-[180px]"
              />
              <span className="text-sm text-ink-500">{fx.base}</span>
            </div>
          </Field>
        )}

        {workflow.steps && workflow.steps.length > 0 && (
          <div className="space-y-2 border-t border-ink-100 pt-4">
            <p className="text-xs font-medium uppercase tracking-wider text-ink-500">
              Étapes de validation
            </p>
            {workflow.steps
              .slice()
              .sort((a, b) => a.step_order - b.step_order)
              .map((step) => (
                <StepRow key={step.id} workflowId={workflow.id} step={step} />
              ))}
          </div>
        )}
      </CardContent>
    </Card>
  );
}

function StepRow({ workflowId, step }: { workflowId: string; step: WorkflowStep }) {
  const { roles } = useEstablishmentRoles();
  // Le référentiel des rôles porte des doublons de slug (anglais +
  // français pour le même rôle — ex. head_receptionist/
  // chef_de_reception) — signalé, non tranché (M06-É19). En
  // attendant, un rôle approbateur ne doit apparaître qu'une fois
  // dans ce sélecteur.
  const roleOptions = roles.filter(
    (r, i) => roles.findIndex((x) => x.name === r.name) === i,
  );
  const updateStep = useUpdateWorkflowStep();

  return (
    <div className="flex items-center justify-between gap-4 rounded-md border border-ink-100 px-4 py-3">
      <div className="min-w-0">
        <p className="text-sm font-medium text-ink-900">
          Étape {step.step_order} — {step.name}
        </p>
      </div>
      <div className="flex items-center gap-3">
        <Tooltip description="Le rôle qui doit valider cette étape avant que la demande puisse avancer.">
          <Select
            value={step.approver_id ?? ""}
            onChange={(e) =>
              updateStep.mutate({
                workflowId,
                stepId: step.id,
                input: { approver_id: e.target.value || null },
              })
            }
            className="min-w-[200px]"
          >
            <option value="" disabled>
              — Choisir un rôle —
            </option>
            {roleOptions.map((r) => (
              <option key={r.slug} value={r.slug}>
                {r.name}
              </option>
            ))}
          </Select>
        </Tooltip>
        <Switch
          checked={step.status === "active"}
          onChange={(checked) =>
            updateStep.mutate({
              workflowId,
              stepId: step.id,
              input: { status: checked ? "active" : "inactive" },
            })
          }
        />
      </div>
    </div>
  );
}
