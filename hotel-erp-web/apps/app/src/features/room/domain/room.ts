/**
 * Room state machine — mirror of backend {@see \App\Domain\Room\Models\RoomStatus}.
 *
 * Rooms cycle through:
 *   VACANT_CLEAN --> OCCUPIED_CLEAN --> VACANT_DIRTY --> VACANT_CLEAN
 *            \-> OUT_OF_SERVICE / OUT_OF_ORDER
 *            \-> BLOCKED (manual hold)
 */

export const ROOM_STATUSES = [
  "VACANT_CLEAN",
  "OCCUPIED_CLEAN",
  "OCCUPIED_DIRTY",
  "VACANT_DIRTY",
  "VACANT_INSPECTED",
  "OUT_OF_SERVICE",
  "OUT_OF_ORDER",
  "BLOCKED",
] as const;

export type RoomStatus = (typeof ROOM_STATUSES)[number];

export const ROOM_STATUS_LABEL: Record<RoomStatus, string> = {
  VACANT_CLEAN: "Vacant / propre",
  OCCUPIED_CLEAN: "Occupé / propre",
  OCCUPIED_DIRTY: "Occupé / sale",
  VACANT_DIRTY: "Vacant / sale",
  VACANT_INSPECTED: "Vacant / inspecté",
  OUT_OF_SERVICE: "Hors service",
  OUT_OF_ORDER: "Hors d'usage",
  BLOCKED: "Bloqué",
};

export const ROOM_STATUS_VARIANT: Record<
  RoomStatus,
  "default" | "info" | "success" | "warning" | "danger"
> = {
  VACANT_CLEAN: "success",
  OCCUPIED_CLEAN: "info",
  OCCUPIED_DIRTY: "warning",
  VACANT_DIRTY: "warning",
  VACANT_INSPECTED: "success",
  OUT_OF_SERVICE: "danger",
  OUT_OF_ORDER: "danger",
  BLOCKED: "danger",
};

export type RoomAction =
  | "checkIn"
  | "checkOut"
  | "markDirty"
  | "markClean"
  | "inspect"
  | "block"
  | "unblock"
  | "maintenance"
  | "release";

const TRANSITIONS: Record<RoomStatus, RoomAction[]> = {
  VACANT_CLEAN: ["checkIn", "block", "maintenance"],
  OCCUPIED_CLEAN: ["checkOut", "markDirty"],
  OCCUPIED_DIRTY: ["checkOut", "markClean"],
  VACANT_DIRTY: ["markClean", "inspect", "block", "maintenance"],
  VACANT_INSPECTED: ["checkIn", "block", "maintenance"],
  OUT_OF_SERVICE: ["release"],
  OUT_OF_ORDER: ["release", "maintenance"],
  BLOCKED: ["unblock", "release"],
};

export function availableRoomActions(status: RoomStatus): RoomAction[] {
  return TRANSITIONS[status] ?? [];
}

export function canPerformRoomAction(
  status: RoomStatus,
  action: RoomAction,
): boolean {
  return availableRoomActions(status).includes(action);
}

export function isRoomAssignable(status: RoomStatus): boolean {
  return status === "VACANT_CLEAN" || status === "VACANT_INSPECTED";
}

export function isRoomOutOfService(status: RoomStatus): boolean {
  return (
    status === "OUT_OF_SERVICE" ||
    status === "OUT_OF_ORDER" ||
    status === "BLOCKED"
  );
}