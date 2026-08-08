/**
 * Housekeeping (Module 15) repository contract.
 */
import type {
  CreateHousekeepingTaskInput,
  HousekeepingTask,
  UUID,
} from "@hotel-erp/domain-types";
import type { Paginated, Query } from "../core/repository";

export interface HousekeepingRepository {
  findTask(id: UUID): Promise<HousekeepingTask | null>;
  listTasks(
    query?: Query<HousekeepingTask>,
  ): Promise<Paginated<HousekeepingTask>>;
  watchTasks(
    query?: Query<HousekeepingTask>,
  ): AsyncIterable<HousekeepingTask[]>;
  planTask(input: CreateHousekeepingTaskInput): Promise<HousekeepingTask>;
  startTask(id: UUID): Promise<HousekeepingTask>;
  completeTask(
    id: UUID,
    actualMinutes: number,
    notes?: string,
  ): Promise<HousekeepingTask>;
  inspectTask(id: UUID, inspectionNotes?: string): Promise<HousekeepingTask>;
  cancelTask(id: UUID, reason?: string): Promise<HousekeepingTask>;
}