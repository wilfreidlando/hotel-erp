/**
 * HTTP implementation of `HousekeepingRepository`.
 */
import type {
  CreateHousekeepingTaskInput,
  HousekeepingTask,
  UUID,
} from "@hotel-erp/domain-types";
import type { HotelErpClient } from "@hotel-erp/api-client";
import type { Paginated, Query } from "../core/repository";
import type { HousekeepingRepository } from "./housekeeping.repository";

export class HttpHousekeepingRepository implements HousekeepingRepository {
  constructor(private readonly client: HotelErpClient) {}

  async findTask(id: UUID): Promise<HousekeepingTask | null> {
    try {
      const res = await this.client.housekeeping.getTask(id);
      return res.data;
    } catch {
      return null;
    }
  }

  async listTasks(): Promise<Paginated<HousekeepingTask>> {
    const result = await this.client.housekeeping.listTasks();
    return {
      items: (result.data ?? []) as HousekeepingTask[],
      nextCursor: null,
    };
  }

  async *watchTasks(): AsyncIterable<HousekeepingTask[]> {
    throw new Error(
      "HttpHousekeepingRepository.watchTasks is not supported — use PowerSyncHousekeepingRepository",
    );
  }

  async planTask(input: CreateHousekeepingTaskInput): Promise<HousekeepingTask> {
    const res = await this.client.housekeeping.planTask(input);
    return res.data;
  }

  async startTask(id: UUID): Promise<HousekeepingTask> {
    const res = await this.client.housekeeping.startTask(id);
    return res.data;
  }

  async completeTask(
    id: UUID,
    actualMinutes: number,
    notes?: string,
  ): Promise<HousekeepingTask> {
    const res = await this.client.housekeeping.completeTask(
      id,
      actualMinutes,
      notes,
    );
    return res.data;
  }

  async inspectTask(id: UUID, inspectionNotes?: string): Promise<HousekeepingTask> {
    const res = await this.client.housekeeping.inspectTask(id, inspectionNotes);
    return res.data;
  }

  async cancelTask(id: UUID, reason?: string): Promise<HousekeepingTask> {
    const res = await this.client.housekeeping.cancelTask(id, reason ?? undefined);
    return res.data;
  }
}