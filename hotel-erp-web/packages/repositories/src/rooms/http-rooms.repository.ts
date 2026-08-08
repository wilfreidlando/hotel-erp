/**
 * HTTP implementation of `RoomsRepository`.
 * Talks to /api/v1/rooms/* via `client.rooms.*`.
 */

import type { ApiResponse, PaginatedResult, Room, RoomStatus, UUID } from "@hotel-erp/domain-types";
import type { HotelErpClient } from "@hotel-erp/api-client";
import type { ListRoomsArgs } from "@hotel-erp/api-client/modules/rooms";
import type { Paginated, Query } from "../core/repository";
import type { RoomsRepository } from "./rooms.repository";

export class HttpRoomsRepository implements RoomsRepository {
  constructor(private readonly client: HotelErpClient) {}

  async findById(id: UUID): Promise<Room | null> {
    const res: ApiResponse<Room> = await this.client.rooms.getRoom(id);
    return res.data ?? null;
  }

  async list(query?: Query<Room>): Promise<Paginated<Room>> {
    const listArgs: ListRoomsArgs | undefined = query
      ? {
          ...(query.filter as Partial<ListRoomsArgs> | undefined),
          page: query.limit,
        }
      : undefined;
    const result: PaginatedResult<Room> = await this.client.rooms.listRooms(listArgs);
    return {
      items: result.data,
      nextCursor: result.meta?.next_cursor ?? null,
    };
  }

  async setStatus(args: { id: UUID; status: RoomStatus; reason?: string; lamport_seq?: number | null }): Promise<Room> {
    const res: ApiResponse<Room> = await this.client.rooms.setStatus(args.id, {
      status: args.status,
      reason: args.reason ?? undefined,
      lamport_seq: args.lamport_seq ?? undefined,
    });
    return res.data;
  }

  async block(args: { id: UUID; reason: string; until?: string }): Promise<Room> {
    const res: ApiResponse<Room> = await this.client.rooms.block(args.id, {
      block_reason: "MAINTENANCE",
      blocked_until: args.until ?? undefined,
      reason: args.reason,
    });
    return res.data;
  }

  async unblock(args: { id: UUID; reason?: string }): Promise<Room> {
    const res: ApiResponse<Room> = await this.client.rooms.unblock(args.id, args.reason ?? null);
    return res.data;
  }

  async *watch(): AsyncIterable<Room[]> {
    throw new Error("HttpRoomsRepository.watch is not supported — use PowerSyncRoomsRepository");
  }
}
