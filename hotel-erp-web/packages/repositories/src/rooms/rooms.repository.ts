/**
 * Rooms repository contract.
 *
 * V1 scope (ADR-0014 §3.5): PowerSync impl for the (terminal) group;
 * Http impl for the (backoffice) group. Both satisfy the same contract.
 */

import type { Room, RoomStatus, UUID } from "@hotel-erp/domain-types";
import type { ObservableRepository, Query, Repository } from "../core/repository";

export interface RoomsRepository extends Repository<Room, UUID>, ObservableRepository<Room> {
  setStatus(args: { id: UUID; status: RoomStatus; reason?: string }): Promise<Room>;
  block(args: { id: UUID; reason: string; until?: string }): Promise<Room>;
  unblock(args: { id: UUID; reason?: string }): Promise<Room>;
}
