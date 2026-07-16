/**
 * HTTP implementation of `RoomsRepository`.
 * Talks to /api/v1/rooms/* via `client.rooms.*`.
 */

import type { Room, RoomStatus, UUID } from "@hotel-erp/domain-types";
import type { HotelErpClient } from "@hotel-erp/api-client";
import type { Paginated, Query } from "../core/repository";
import type { RoomsRepository } from "./rooms.repository";

export class HttpRoomsRepository implements RoomsRepository {
  constructor(private readonly client: HotelErpClient) {}

  async findById(id: UUID): Promise<Room | null> {
    const res = await this.client.rooms.getRoom(id);
    return (res as { data: Room }).data ?? null;
  }

  async list(query?: Query<Room>): Promise<Paginated<Room>> {
    const result = await this.client.rooms.listRooms(query as never);
    // The api-client returns PaginatedResult<Room>; the repository
    // wraps it in { items, nextCursor }.
    return {
      items: result.data,
      nextCursor: result.meta?.next_cursor ?? null,
    };
  }

  async setStatus(args: { id: UUID; status: RoomStatus; reason?: string; lamport_seq?: number | null }): Promise<Room> {
    const res = await this.client.rooms.setStatus(args.id, {
      status: args.status,
      reason: args.reason,
      lamport_seq: args.lamport_seq ?? null,
    });
    return (res as { data: Room }).data;
  }

  async block(args: { id: UUID; reason: string; until?: string }): Promise<Room> {
    const res = await this.client.rooms.block(args.id, {
      block_reason: "MAINTENANCE",
      blocked_until: args.until ?? null,
      reason: args.reason,
    });
    return (res as { data: Room }).data;
  }

  async unblock(args: { id: UUID; reason?: string }): Promise<Room> {
    const res = await this.client.rooms.unblock(args.id, args.reason ?? null);
    return (res as { data: Room }).data;
  }

  async *watch(): AsyncIterable<Room[]> {
    throw new Error("HttpRoomsRepository.watch is not supported — use PowerSyncRoomsRepository");
  }
}
