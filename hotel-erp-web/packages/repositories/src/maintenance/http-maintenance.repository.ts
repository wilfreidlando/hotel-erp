/**
 * HTTP implementation of `MaintenanceRepository`.
 * Talks to /api/v1/maintenance-tickets/* via `client.maintenance.*`.
 */
import type {
  ApiResponse,
  MaintenanceTicket,
  PaginatedResult,
  UUID,
} from "@hotel-erp/domain-types";
import type { HotelErpClient } from "@hotel-erp/api-client";
import type { Paginated, Query } from "../core/repository";
import type { MaintenanceRepository } from "./maintenance.repository";

export class HttpMaintenanceRepository implements MaintenanceRepository {
  constructor(private readonly client: HotelErpClient) {}

  async findById(id: UUID): Promise<MaintenanceTicket | null> {
    const res: ApiResponse<MaintenanceTicket> = await this.client.maintenance.getTicket(id);
    return res.data ?? null;
  }

  async list(query?: Query<MaintenanceTicket>): Promise<Paginated<MaintenanceTicket>> {
    const args: Record<string, unknown> = {};
    if (query?.filter) Object.assign(args, query.filter);
    if (query?.limit !== undefined) args.per_page = query.limit;

    const result: PaginatedResult<MaintenanceTicket> =
      await this.client.maintenance.listTickets(args as never);
    return {
      items: result.data,
      nextCursor: result.meta?.next_cursor ?? null,
    };
  }

  async *watch(): AsyncIterable<MaintenanceTicket[]> {
    throw new Error(
      "HttpMaintenanceRepository.watch is not supported — use PowerSyncMaintenanceRepository",
    );
  }
}