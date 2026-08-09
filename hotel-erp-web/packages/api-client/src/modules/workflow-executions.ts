/**
 * Sprint M3 — Workflow executions API client.
 *
 * Operators use this module to list pending workflow executions
 * (those awaiting their approval), read the audit timeline of a
 * specific execution, and approve/reject pending steps. The
 * backend's {@see \App\Domain\Configuration\Actions\ExecuteWorkflowAction}
 * handles the persistence + state transitions.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  ApproveWorkflowStepInput,
  RejectWorkflowStepInput,
  WorkflowExecutionWithDefinition,
  WorkflowStepLog,
  WorkflowExecutionStatus,
  UUID,
} from "@hotel-erp/domain-types";

export interface ListWorkflowExecutionsArgs {
  establishment_id?: UUID;
  status?: WorkflowExecutionStatus | WorkflowExecutionStatus[];
  entity_type?: string;
  page?: number;
  per_page?: number;
}

export class WorkflowExecutionsClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Listing / detail ------------------------------------------------

  public async list(args?: ListWorkflowExecutionsArgs): Promise<ApiResponse<WorkflowExecutionWithDefinition[]>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<ApiResponse<WorkflowExecutionWithDefinition[]>>(
      `/establishment/configuration/workflow-executions${qs}`,
    );
  }

  public async get(id: UUID): Promise<ApiResponse<WorkflowExecutionWithDefinition>> {
    return this.http.fetchJson<ApiResponse<WorkflowExecutionWithDefinition>>(
      `/establishment/configuration/workflow-executions/${id}`,
    );
  }

  public async listLogs(id: UUID): Promise<ApiResponse<WorkflowStepLog[]>> {
    return this.http.fetchJson<ApiResponse<WorkflowStepLog[]>>(
      `/establishment/configuration/workflow-executions/${id}/logs`,
    );
  }

  // ---- Operator actions ---------------------------------------------

  public async approve(input: ApproveWorkflowStepInput): Promise<ApiResponse<WorkflowExecutionWithDefinition>> {
    return this.http.fetchJson<ApiResponse<WorkflowExecutionWithDefinition>>(
      `/establishment/configuration/workflow-executions/${input.execution_id}/approve`,
      {
        method: "POST",
        body: JSON.stringify({
          step_id: input.step_id,
          notes: input.notes,
        }),
      },
    );
  }

  public async reject(input: RejectWorkflowStepInput): Promise<ApiResponse<WorkflowExecutionWithDefinition>> {
    return this.http.fetchJson<ApiResponse<WorkflowExecutionWithDefinition>>(
      `/establishment/configuration/workflow-executions/${input.execution_id}/reject`,
      {
        method: "POST",
        body: JSON.stringify({
          step_id: input.step_id,
          reason: input.reason,
        }),
      },
    );
  }
}