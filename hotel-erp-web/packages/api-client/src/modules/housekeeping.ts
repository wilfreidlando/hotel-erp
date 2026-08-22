/**
 * Module 15 — Housekeeping tasks.
 *
 * Mirrors `hotel-erp-api/app/Http/Controllers/Api/V1/Housekeeping/HousekeepingTaskController.php`
 * (see routes/api.php lines for `/housekeeping-tasks/*`).
 *
 * State machine: see
 * `hotel-erp-api/app/Domain/Housekeeping/Models/HousekeepingTaskStatus.php`.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CreateHousekeepingTaskInput,
  HousekeepingTask,
  ListHousekeepingTasksArgs,
  PaginatedResult,
  UUID,
} from "@hotel-erp/domain-types";

export class HousekeepingClient {
  public constructor(private readonly http: HttpClient) {}

  public async listTasks(
    args?: ListHousekeepingTasksArgs,
  ): Promise<PaginatedResult<HousekeepingTask>> {
    return this.http.fetchJson<PaginatedResult<HousekeepingTask>>(
      `/housekeeping-tasks`,
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }

  public async getTask(id: UUID): Promise<ApiResponse<HousekeepingTask>> {
    return this.http.fetchJson<ApiResponse<HousekeepingTask>>(
      `/housekeeping-tasks/${id}`,
    );
  }

  public async planTask(
    input: CreateHousekeepingTaskInput,
  ): Promise<ApiResponse<HousekeepingTask>> {
    return this.http.fetchJson<ApiResponse<HousekeepingTask>>(
      `/housekeeping-tasks`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async startTask(id: UUID): Promise<ApiResponse<HousekeepingTask>> {
    return this.http.fetchJson<ApiResponse<HousekeepingTask>>(
      `/housekeeping-tasks/${id}/start`,
      { method: "POST" },
    );
  }

  public async completeTask(
    id: UUID,
    actualMinutes: number,
    notes?: string,
    productsUsed?: Array<{ stock_item_id: UUID; quantity: number }>,
  ): Promise<ApiResponse<HousekeepingTask>> {
    return this.http.fetchJson<ApiResponse<HousekeepingTask>>(
      `/housekeeping-tasks/${id}/complete`,
      {
        method: "POST",
        body: JSON.stringify({
          actual_minutes: actualMinutes,
          notes: notes ?? null,
          products_used: productsUsed && productsUsed.length > 0 ? productsUsed : undefined,
        }),
      },
    );
  }

  public async inspectTask(
    id: UUID,
    inspectionNotes?: string,
  ): Promise<ApiResponse<HousekeepingTask>> {
    return this.http.fetchJson<ApiResponse<HousekeepingTask>>(
      `/housekeeping-tasks/${id}/inspect`,
      { method: "POST", body: JSON.stringify({ inspection_notes: inspectionNotes ?? null }) },
    );
  }

  public async cancelTask(
    id: UUID,
    reason?: string,
  ): Promise<ApiResponse<HousekeepingTask>> {
    return this.http.fetchJson<ApiResponse<HousekeepingTask>>(
      `/housekeeping-tasks/${id}/cancel`,
      { method: "POST", body: JSON.stringify({ reason: reason ?? null }) },
    );
  }

  /**
   * COMPLETED → IN_PROGRESS (gouvernante rejected the inspection,
   * room is reset to vacant_dirty, `rework_count++`).
   */
  public async rejectInspection(
    id: UUID,
    reason: string,
  ): Promise<ApiResponse<HousekeepingTask>> {
    return this.http.fetchJson<ApiResponse<HousekeepingTask>>(
      `/housekeeping-tasks/${id}/reject`,
      { method: "POST", body: JSON.stringify({ reason }) },
    );
  }

  /**
   * Re-assign the task to a different agent (any non-terminal state).
   */
  public async reassignTask(
    id: UUID,
    assignedToUserId: string | null,
  ): Promise<ApiResponse<HousekeepingTask>> {
    return this.http.fetchJson<ApiResponse<HousekeepingTask>>(
      `/housekeeping-tasks/${id}/reassign`,
      { method: "POST", body: JSON.stringify({ assigned_to_user_id: assignedToUserId }) },
    );
  }

  /**
   * Agent flags a maintenance anomaly from a task — creates a
   * Module 16 ticket and links it on the task. The `category` is
   * forced to `housekeeping_anomaly` server-side.
   */
  public async signalMaintenanceAnomaly(
    id: UUID,
    title: string,
    description: string,
  ): Promise<ApiResponse<HousekeepingTask>> {
    return this.http.fetchJson<ApiResponse<HousekeepingTask>>(
      `/housekeeping-tasks/${id}/signal-anomaly`,
      { method: "POST", body: JSON.stringify({ title, description }) },
    );
  }

  /**
   * Auto-generate the daily plan from today's checkouts. Idempotent
   * (rooms already planned are skipped). Returns the freshly-created
   * PENDING tasks.
   */
  public async generateDailyPlan(
    date?: string,
  ): Promise<ApiResponse<HousekeepingTask[]>> {
    return this.http.fetchJson<ApiResponse<HousekeepingTask[]>>(
      `/housekeeping-tasks/generate-daily`,
      { method: "POST", body: JSON.stringify({ date: date ?? null }) },
    );
  }
}
