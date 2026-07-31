/**
 * HTTP implementation of `ReservationsRepository`.
 * Talks to /api/v1/reservations/* via `client.reservations.*`.
 */
import type {
  ApiResponse,
  PaginatedResult,
  Reservation,
  UUID,
} from "@hotel-erp/domain-types";
import type { HotelErpClient } from "@hotel-erp/api-client";
import type { Paginated, Query } from "../core/repository";
import type { ReservationsRepository } from "./reservations.repository";

export class HttpReservationsRepository implements ReservationsRepository {
  constructor(private readonly client: HotelErpClient) {}

  async findById(id: UUID): Promise<Reservation | null> {
    const res: ApiResponse<Reservation> = await this.client.reservations.get(id);
    return res.data ?? null;
  }

  async list(query?: Query<Reservation>): Promise<Paginated<Reservation>> {
    const args: Record<string, unknown> = {};
    if (query?.filter) Object.assign(args, query.filter);
    if (query?.limit !== undefined) args.per_page = query.limit;

    const result: PaginatedResult<Reservation> =
      await this.client.reservations.list(args as never);
    return {
      items: result.data,
      nextCursor: result.meta?.next_cursor ?? null,
    };
  }

  async *watch(): AsyncIterable<Reservation[]> {
    throw new Error(
      "HttpReservationsRepository.watch is not supported — use PowerSyncReservationsRepository",
    );
  }
}