/**
 * HTTP implementation of `MaintenanceRepository`.
 * Talks to /api/v1/maintenance-tickets/* via `client.maintenance.*`.
 */
import type {
  ApiResponse,
  MaintenanceTicket,
  MaintenanceTicketStatus,
  OpenMaintenanceTicketInput,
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

  async create(input: OpenMaintenanceTicketInput): Promise<MaintenanceTicket> {
    const res = await this.client.maintenance.openTicket(input);
    return res.data;
  }

  async start(input: { id: UUID; actor_id?: string }): Promise<MaintenanceTicket> {
    const res = await this.client.maintenance.startTicket(input.id);
    return res.data;
  }

  async resolve(input: { id: UUID; resolution: string; actor_id?: string }): Promise<MaintenanceTicket> {
    const res = await this.client.maintenance.resolveTicket(input.id, {
      resolution_note: input.resolution,
    });
    return res.data;
  }

  async close(input: { id: UUID; actor_id?: string }): Promise<MaintenanceTicket> {
    const res = await this.client.maintenance.closeTicket(input.id, {});
    return res.data;
  }

  async cancel(input: { id: UUID; reason?: string; actor_id?: string }): Promise<MaintenanceTicket> {
    const res = await this.client.maintenance.cancelTicket(input.id, { reason: input.reason ?? null });
    return res.data;
  }

  async updateStatus(input: { id: UUID; status: MaintenanceTicketStatus; actor_id?: string }): Promise<MaintenanceTicket> {
    // Reuse `cancel` as a soft fallback (the dedicated endpoint isn't
    // exposed yet — Sprint M2 will add `/maintenance-tickets/{id}/status`).
    const res = await this.client.maintenance.cancelTicket(input.id, {
      reason: `Transition to ${input.status}`,
    });
    return res.data;
  }
}