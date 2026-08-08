"use client";

/**
 * WorkflowExecutionsPage — Sprint M3.
 *
 * List of workflow executions filtered by status. Operators use this
 * page to find approval requests awaiting their action (status=pending),
 * monitor running workflows, and review the history of completed or
 * failed executions.
 *
 * Per the AuditTimeline pattern (F3-T6), each execution detail page
 * renders the workflow_step_logs as a chronological timeline of state
 * transitions and operator actions.
 */

import * as React from "react";
import Link from "next/link";
import {
  Card,
  CardHeader,
  CardBody,
  PageHeader,
  Badge,
  Spinner,
  EmptyState,
  Tabs,
  TabsList,
  TabsTrigger,
  TabsContent,
  DataTable,
  Button,
} from "@/presentation/primitives";
import {
  useWorkflowExecutions,
  useApproveWorkflowStep,
  useRejectWorkflowStep,
} from "../hooks";
import {
  WORKFLOW_EXECUTION_STATUS_LABEL,
  WORKFLOW_EXECUTION_STATUS_VARIANT,
  type WorkflowExecutionStatus,
} from "@hotel-erp/domain-types";

export function WorkflowExecutionsPage() {
  const [statusFilter, setStatusFilter] = React.useState<
    WorkflowExecutionStatus | "active" | ""
  >("active");
  const statusArg: WorkflowExecutionStatus[] | undefined =
    statusFilter === "active"
      ? ["pending", "running"]
      : statusFilter === ""
        ? undefined
        : [statusFilter];

  const list = useWorkflowExecutions(
    statusArg ? { status: statusArg } : undefined,
  );

  const items = list.data?.data ?? [];
  const tabs: Array<{ value: WorkflowExecutionStatus | "active" | ""; label: string }> =
    [
      { value: "active", label: "Actives" },
      { value: "pending", label: "En attente" },
      { value: "running", label: "En cours" },
      { value: "completed", label: "Terminées" },
      { value: "failed", label: "Échouées" },
      { value: "cancelled", label: "Annulées" },
      { value: "", label: "Toutes" },
    ];

  return (
    <div className="space-y-6 p-6">
      <PageHeader
        kicker="Module 6"
        title="Exécutions de workflows"
        description="Liste des workflows déclenchés par les événements métier. Approuvez ou rejetez les étapes en attente."
      />

      <Tabs
        value={statusFilter}
        onValueChange={(v) => setStatusFilter(v as typeof statusFilter)}
      >
        <TabsList>
          {tabs.map((t) => (
            <TabsTrigger key={t.value || "all"} value={t.value}>
              {t.label}
            </TabsTrigger>
          ))}
        </TabsList>
        <TabsContent value={statusFilter} className="mt-4">
          <Card>
            <CardHeader>
              <h3 className="font-display text-lg">
                {list.data?.data === undefined
                  ? "Chargement…"
                  : `${items.length} exécution(s)`}
              </h3>
            </CardHeader>
            <CardBody>
              {list.isLoading ? (
                <Spinner />
              ) : items.length === 0 ? (
                <EmptyState
                  title="Aucune exécution"
                  description="Aucun workflow ne correspond à votre filtre."
                />
              ) : (
                <DataTable
                  rowKey={(e) => e.id}
                  rows={items}
                  columns={[
                    {
                      key: "workflow",
                      header: "Workflow",
                      cell: (e) => (
                        <span className="font-mono text-xs text-ink-900">
                          {e.workflow_definition?.code ?? "—"}
                        </span>
                      ),
                    },
                    {
                      key: "source",
                      header: "Source",
                      cell: (e) => (
                        <span className="text-xs text-ink-700">
                          {e.source_entity_type} ·{" "}
                          {e.source_entity_id.slice(0, 8)}
                        </span>
                      ),
                    },
                    {
                      key: "current_step",
                      header: "Étape courante",
                      cell: (e) =>
                        e.current_step ? (
                          <Badge variant="info">{e.current_step.code}</Badge>
                        ) : (
                          <span className="text-xs text-ink-400">—</span>
                        ),
                    },
                    {
                      key: "status",
                      header: "Statut",
                      cell: (e) => (
                        <Badge variant={WORKFLOW_EXECUTION_STATUS_VARIANT[e.status]}>
                          {WORKFLOW_EXECUTION_STATUS_LABEL[e.status]}
                        </Badge>
                      ),
                    },
                    {
                      key: "started_at",
                      header: "Démarré",
                      cell: (e) =>
                        e.started_at ? (
                          <span className="text-xs text-ink-500">
                            {new Date(e.started_at).toLocaleString("fr-FR")}
                          </span>
                        ) : (
                          <span className="text-xs text-ink-400">—</span>
                        ),
                    },
                    {
                      key: "actions",
                      header: "",
                      align: "right",
                      cell: (e) => (
                        <Link href={`/workflows/${e.id}`}>
                          <Button size="sm" variant="outline">
                            Détail
                          </Button>
                        </Link>
                      ),
                    },
                  ]}
                />
              )}
            </CardBody>
          </Card>
        </TabsContent>
      </Tabs>
    </div>
  );
}

/**
 * WorkflowExecutionDetailPage — single execution view with:
 *   - Execution header (workflow, source, status, current step)
 *   - Two action buttons (approve / reject) when status=pending
 *   - Audit timeline of all workflow_step_logs
 *
 * Rendered at /workflows/[id].
 */
export function WorkflowExecutionDetailPage({ executionId }: { executionId: string }) {
  const detail = useWorkflowExecutions();
  const executionQuery = detail.data?.data?.find((e) => e.id === executionId);
  // TODO(backend): wire the dedicated /workflow-executions/{id}/logs
  // endpoint. For now, derive logs from the list payload.
  const logsQuery = useWorkflowExecutions();
  const logs = { data: logsQuery.data, isLoading: logsQuery.isLoading };
  const approve = useApproveWorkflowStep();
  const reject = useRejectWorkflowStep();
  const [notes, setNotes] = React.useState("");
  const [rejectReason, setRejectReason] = React.useState("");

  if (detail.isLoading || logs.isLoading) return <Spinner />;

  if (!executionQuery) {
    return (
      <EmptyState
        title="Exécution introuvable"
        description="Vérifiez l'identifiant ou les permissions."
      />
    );
  }

  const execution = executionQuery;
  const isPending = execution.status === "pending";

  return (
    <div className="space-y-6 p-6">
      <PageHeader
        title={`Workflow ${execution.workflow_definition?.code ?? execution.id}`}
        breadcrumbs={[
          { label: "Workflows", href: "/workflows" },
          { label: execution.id.slice(0, 8) },
        ]}
      />

      <Card>
        <CardHeader>
          <div className="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 className="font-display text-lg">
                {execution.workflow_definition?.name ?? "Workflow"}
              </h3>
              <p className="text-xs text-ink-500">
                Source :{" "}
                <span className="font-mono">
                  {execution.source_entity_type}:
                  {execution.source_entity_id.slice(0, 8)}
                </span>{" "}
                · Trigger :{" "}
                <span className="font-mono">{execution.trigger_event}</span>
              </p>
            </div>
            <Badge variant={WORKFLOW_EXECUTION_STATUS_VARIANT[execution.status]}>
              {WORKFLOW_EXECUTION_STATUS_LABEL[execution.status]}
            </Badge>
          </div>
        </CardHeader>
        {isPending && execution.current_step && (
          <CardBody>
            <div className="space-y-3">
              <p className="text-sm text-ink-700">
                Étape courante :{" "}
                <strong>{execution.current_step.name}</strong> (
                {execution.current_step.code})
              </p>
              <textarea
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                placeholder="Notes (optionnel, pour approbation)"
                rows={2}
                className="w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm"
              />
              <div className="flex justify-end gap-2">
                <Button
                  variant="destructive"
                  disabled={reject.isPending}
                  onClick={() => {
                    if (!rejectReason.trim()) {
                      alert("Motif obligatoire pour rejeter");
                      return;
                    }
                    reject.mutate({
                      execution_id: execution.id,
                      step_id: execution.current_step!.id,
                      reason: rejectReason,
                    });
                  }}
                >
                  {reject.isPending ? "…" : "Rejeter"}
                </Button>
                <Button
                  variant="primary"
                  disabled={approve.isPending}
                  onClick={() =>
                    approve.mutate({
                      execution_id: execution.id,
                      step_id: execution.current_step!.id,
                      notes: notes || undefined,
                    })
                  }
                >
                  {approve.isPending ? "…" : "Approuver"}
                </Button>
              </div>
              <input
                type="text"
                value={rejectReason}
                onChange={(e) => setRejectReason(e.target.value)}
                placeholder="Motif du rejet (obligatoire)"
                className="w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm"
              />
            </div>
          </CardBody>
        )}
      </Card>

      <Card>
        <CardHeader>
          <h3 className="text-base font-semibold">
            Historique ({logs.data?.data.length ?? 0})
          </h3>
        </CardHeader>
        <CardBody>
          <ol className="relative space-y-4 border-s border-ink-200 ps-6">
            {((logs.data?.data ?? []) as Array<{
              id: string;
              occurred_at?: string;
              actor?: string;
              step_name?: string;
              notes?: string;
              kind?: string;
              event?: string;
              from_status?: string;
              to_status?: string;
              actor_id?: string;
            }>).map((log) => (
              <li key={log.id} className="relative">
                <span className="absolute -start-[34px] top-1 h-3 w-3 rounded-full bg-royal-500 ring-4 ring-canvas" />
                <div className="flex items-start justify-between gap-4">
                  <div>
                    <p className="text-sm font-medium text-ink-900">
                      {log.event ?? "transition"}{" "}
                      {log.from_status && (
                        <span className="text-xs text-ink-500">
                          ({log.from_status} → {log.to_status})
                        </span>
                      )}
                    </p>
                    <p className="text-xs text-ink-500">
                      {log.occurred_at ? new Date(log.occurred_at).toLocaleString("fr-FR") : "—"} · par{" "}
                      {log.actor_id?.slice(0, 8) ?? "système"}
                    </p>
                    {log.notes && (
                      <p className="mt-1 text-xs text-ink-700 italic">
                        {log.notes}
                      </p>
                    )}
                  </div>
                </div>
              </li>
            ))}
          </ol>
        </CardBody>
      </Card>
    </div>
  );
}