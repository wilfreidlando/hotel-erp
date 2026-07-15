/**
 * HTTP implementation of `RoomsRepository`.
 *
 * Talks to the Laravel API over JSON. Pages that mount this
 * repository are *online-only* (they assume connectivity at all times
 * — use the `(backoffice)` route group for these).
 *
 * The repository does not cache responses itself. TanStack Query, used
 * by `hooks/queries/use-rooms.ts`, owns the caching layer. The
 * repository is a thin translation layer between the API client and
 * the domain types.
 */

import type {
  ApiResponse,
  AssignRoomInput,
  BlockRoomInput,
  CleaningBoardResponse,
  CartographyResponse,
  CreateRoomInput,
  PaginatedResult,
  Room,
  RoomRackResponse,
  RoomStatusHistoryEntry,
  SetRoomStatusInput,
  UpdateRoomInput,
  UUID,
} from "@hotel-erp/domain-types";

import { getApiClient } from "@/lib/api-client";
import type {
  AssignRoomArgs,
  BlockRoomArgs,
  GetCartographyArgs,
  GetCleaningBoardArgs,
  GetRoomArgs,
  GetRoomHistoryArgs,
  GetRoomRackArgs,
  ListRoomsArgs,
  RoomsRepository,
  SetRoomStatusArgs,
} from "./contracts";

export class HttpRoomsRepository implements RoomsRepository {
  public async list(args?: ListRoomsArgs): Promise<PaginatedResult<Room>> {
    return getApiClient().listRooms(args);
  }

  public async get(args: GetRoomArgs): Promise<Room> {
    const res = await getApiClient().getRoom(args.id);
    return (res as ApiResponse<Room>).data;
  }

  public async create(input: CreateRoomInput): Promise<Room> {
    const res = await getApiClient().createRoom(input);
    return (res as ApiResponse<Room>).data;
  }

  public async update(args: { id: UUID; input: UpdateRoomInput }): Promise<Room> {
    const res = await getApiClient().updateRoom(args.id, args.input);
    return (res as ApiResponse<Room>).data;
  }

  public async setStatus(args: SetRoomStatusArgs): Promise<Room> {
    return getApiClient().setRoomStatus(args.id, args.input.status, args.input.reason);
  }

  public async block(args: BlockRoomArgs): Promise<Room> {
    return getApiClient().blockRoom(args.id, args.input);
  }

  public async unblock(args: { id: UUID; reason?: string | null }): Promise<Room> {
    return getApiClient().unblockRoom(args.id, args.reason);
  }

  public async assign(args: AssignRoomArgs): Promise<Room> {
    return getApiClient().assignRoom(args.id, args.input as AssignRoomInput);
  }

  public async markHousekeepingDone(args: { id: UUID }): Promise<Room> {
    return getApiClient().markHousekeepingDone(args.id);
  }

  public async rack(args: GetRoomRackArgs): Promise<RoomRackResponse> {
    return getApiClient().getRoomsRack({
      establishment_id: args.establishment_id,
      date: args.date,
      floor: args.floor,
    });
  }

  public async cleaningBoard(args: GetCleaningBoardArgs): Promise<CleaningBoardResponse> {
    return getApiClient().getCleaningBoard({
      establishment_id: args.establishment_id,
      date: args.date,
    });
  }

  public async cartography(args: GetCartographyArgs): Promise<CartographyResponse> {
    return getApiClient().getCartography({
      establishment_id: args.establishment_id,
      floor: args.floor,
    });
  }

  public async history(args: GetRoomHistoryArgs): Promise<RoomStatusHistoryEntry[]> {
    const res = await getApiClient().getRoomHistory(args.id, args.limit);
    return (res as ApiResponse<RoomStatusHistoryEntry[]>).data;
  }
}
