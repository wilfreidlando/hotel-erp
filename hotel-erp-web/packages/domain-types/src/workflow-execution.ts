/**
 * Module 6 (Configuration) — Workflow execution DTOs.
 *
 * Sprint M3 — the workflow engine produces persistent
 * `WorkflowExecution` rows (one per concrete execution of a
 * `WorkflowDefinition`). Operators see them on a dedicated page,
 * approve/reject pending steps, and read the audit trail.
 *
 * Mirrors `hotel-erp-api/app/Domain/Configuration/Models/Executions/WorkflowExecution.php`.
 */

import type { ISODateString, UUID } from "./common";

export type WorkflowExecutionStatus =
  | "pending"
  | "running"
  | "completed"
  | "failed"
  | "cancelled";

export const WORKFLOW_EXECUTION_STATUS_LABEL: Record<WorkflowExecutionStatus, string> = {
  pending: "En attente",
  running: "En cours",
  completed: "Terminée",
  failed: "Échouée",
  cancelled: "Annulée",
};

export const WORKFLOW_EXECUTION_STATUS_VARIANT: Record<
  WorkflowExecutionStatus,
  "info" | "warning" | "success" | "danger" | "muted"
> = {
  pending: "warning",
  running: "info",
  completed: "success",
  failed: "danger",
  cancelled: "muted",
};

export interface WorkflowStepLog {
  id: UUID;
  workflow_execution_id: UUID;
  workflow_step_id: UUID | null;
  from_status: WorkflowExecutionStatus | null;
  to_status: WorkflowExecutionStatus;
  event: string | null;
  actor_id: UUID | null;
  notes: string | null;
  payload: Record<string, unknown> | null;
  occurred_at: ISODateString;
}

export interface WorkflowExecution {
  id: UUID;
  workflow_definition_id: UUID;
  establishment_id: UUID;
  source_entity_id: UUID;
  source_entity_type: string;
  trigger_event: string;
  current_step_id: UUID | null;
  status: WorkflowExecutionStatus;
  context: Record<string, unknown> | null;
  result: Record<string, unknown> | null;
  started_at: ISODateString | null;
  completed_at: ISODateString | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface WorkflowExecutionWithDefinition extends WorkflowExecution {
  workflow_definition: {
    id: UUID;
    code: string;
    name: string;
    entity_type: string;
    trigger_event: string;
  };
  current_step: {
    id: UUID;
    code: string;
    name: string;
    step_order: number;
    approver_type: string | null;
  } | null;
}

export interface ApproveWorkflowStepInput {
  execution_id: UUID;
  step_id: UUID;
  notes?: string;
}

export interface RejectWorkflowStepInput {
  execution_id: UUID;
  step_id: UUID;
  reason: string;
}