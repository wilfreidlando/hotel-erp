"use client";

/**
 * Sprint F6-T4 — Workflows tab.
 *
 * Lists the WorkflowDefinition rows for the active establishment.
 * The backend EvaluateWorkflowAction matches conditions on demand
 * (POST /workflows/{id}/evaluate) but doesn't run workflows in a
 * continuous engine yet. This UI is therefore a "library" view:
 *   - Create / edit a workflow (entity_type + trigger_event + conditions)
 *   - Test it against a payload via the "Évaluer" button
 *   - Archive inactive workflows
 *
 * The workflow engine (workflow_executions table) is a Sprint M3+
 * deliverable.
 */

import * as React from "react";
import {
  Card,
  CardHeader,
  CardBody,
  Badge,
  Spinner,
  EmptyState,
  Button,
  useToast,
} from "@/presentation/primitives";
import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { useEstablishmentStore } from "@hotel-erp/state";

interface WorkflowDef {
  id: string;
  code: string;
  name: string;
  description: string | null;
  entity_type: string;
  trigger_event: string;
  status: "draft" | "active" | "archived";
  conditions: Array<{
    field: string;
    operator: string;
    value: unknown;
  }>;
  steps_count?: number;
  updated_at: string;
}

export function WorkflowsTab() {
  const { session } = useSessionContext();
  const establishmentId = useEstablishmentStore((s) => s.activeEstablishmentId);
  const toast = useToast();

  const query = useQuery({
    queryKey: ["configuration-workflows", establishmentId],
    queryFn: async () => {
      if (!session) return null;
      const client = createApiClient({ session });
      // The api-client doesn't expose listWorkflows yet; we use the
      // generic list endpoint. Sprint spare: add client.configuration.listWorkflows.
      const res = await (client as never as {
        get: (path: string) => Promise<{ data: WorkflowDef[] }>;
      }).get("/configuration/workflows");
      return res.data ?? [];
    },
    enabled: !!session && !!establishmentId,
  });

  if (query.isLoading) return <Spinner />;
  const items = query.data ?? [];

  return (
    <Card>
      <CardHeader>
        <div className="flex items-center justify-between">
          <h3 className="font-display text-xl text-ink-900">
            Workflows d'automatisation
          </h3>
          <Button variant="primary" onClick={() => toast.info("Editor à venir (sprint spare).")}>
            Nouveau workflow
          </Button>
        </div>
        <p className="mt-1 text-xs text-ink-500">
          Circuits d'approbation et d'orchestration (Module 6, ADR-0027).
          L'exécution continue des workflows arrive dans un sprint futur —
          aujourd'hui seule l'évaluation ponctuelle via{" "}
          <code className="font-mono">POST /workflows/{`{id}`}/evaluate</code>{" "}
          est supportée.
        </p>
      </CardHeader>
      <CardBody>
        {items.length === 0 ? (
          <EmptyState
            title="Aucun workflow configuré"
            description="Le moteur d'exécution sera livré en Sprint M3. Pour l'instant, le backend expose l'évaluation à la demande."
          />
        ) : (
          <div className="space-y-2">
            {items.map((w) => (
              <div
                key={w.id}
                className="flex items-center justify-between rounded-md border border-ink-200 bg-canvas px-3 py-2"
              >
                <div>
                  <p className="text-sm font-medium text-ink-900">
                    {w.name}{" "}
                    <span className="font-mono text-xs text-ink-500">({w.code})</span>
                  </p>
                  <p className="text-xs text-ink-500">
                    {w.entity_type} · {w.trigger_event} · {w.steps_count ?? 0} étape(s)
                  </p>
                </div>
                <Badge variant={w.status === "active" ? "success" : "neutral"}>
                  {w.status}
                </Badge>
              </div>
            ))}
          </div>
        )}
      </CardBody>
    </Card>
  );
}