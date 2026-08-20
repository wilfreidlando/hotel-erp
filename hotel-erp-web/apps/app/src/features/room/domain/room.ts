/**
 * Room state machine — mirror of backend {@see \App\Domain\Room\Models\RoomStatus}.
 *
 * Rooms cycle through:
 *   vacant_clean --> occupied_clean --> vacant_dirty --> vacant_clean
 *                 \-> cleaning_in_progress (Chantier 17, M2-É3)
 *                 \-> out_of_service / out_of_order
 *                 \-> blocked (manual hold)
 *
 * Le type `RoomStatus` est importé depuis `@hotel-erp/domain-types`
 * pour rester aligné sur le format JSON wire (snake_case, identique
 * aux valeurs de l'enum PHP). Cette ré-export locale préserve la
 * compatibilité avec les consommateurs qui font `import { RoomStatus }
 * from "@/features/room/domain/room"`.
 *
 * Les libellés parlables vivent dans `@/presentation/status/status-labels`
 * (registre unique, règle « l'interface ne parle que le métier »).
 */

import type { RoomStatus } from "@hotel-erp/domain-types";
import { ROOM_STATUS_LABELS } from "@/presentation/status/status-labels";

export type { RoomStatus };

export const ROOM_STATUSES = [
  "vacant_clean",
  "vacant_dirty",
  "cleaning_in_progress",
  "occupied_clean",
  "occupied_dirty",
  "inspected",
  "out_of_service",
  "out_of_order",
  "blocked",
] as const satisfies readonly RoomStatus[];

/** Libellé affichable d'un statut de chambre. Source unique = registre central. */
export const ROOM_STATUS_LABEL = ROOM_STATUS_LABELS;

export const ROOM_STATUS_VARIANT: Record<
  RoomStatus,
  "default" | "info" | "success" | "warning" | "danger"
> = {
  vacant_clean: "success",
  vacant_dirty: "warning",
  cleaning_in_progress: "info",
  occupied_clean: "info",
  occupied_dirty: "warning",
  inspected: "success",
  out_of_service: "danger",
  out_of_order: "danger",
  blocked: "danger",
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
  vacant_clean: ["checkIn", "block", "maintenance"],
  occupied_clean: ["checkOut", "markDirty"],
  occupied_dirty: ["checkOut", "markClean"],
  vacant_dirty: ["markClean", "inspect", "block", "maintenance"],
  inspected: ["checkIn", "block", "maintenance"],
  out_of_service: ["release"],
  out_of_order: ["release", "maintenance"],
  blocked: ["unblock", "release"],
  // Chantier 17 — M2-É3 : une chambre en ménage en cours n'est
  // pas un point de décision — seule la gouvernante peut la faire
  // sortir de cet état (via MarkHousekeepingDone, qui passe à
  // vacant_clean ou vacant_inspected selon la politique).
  cleaning_in_progress: [],
};

/**
 * Une chambre peut-elle être attribuée à une nouvelle réservation ?
 * Chantier 17 — Vague 1 (M2-É1 fermé) : la règle « aucune exception »
 * de M2-11 est appliquée par construction. Le contrat métier
 * correspondant vit côté backend dans `RoomStatus::isAssignable()`.
 * Ce miroir frontend sert à l'UI pour griser / désactiver le bouton
 * d'attribution — toute divergence avec le backend serait un
 * contrat cassé (à signaler par un test d'architecture).
 */
export function isRoomAssignable(status: RoomStatus): boolean {
  // Match exact backend : `RoomStatus::isAssignable()` n'accepte
  // QUE `vacant_clean` et `vacant_inspected` (mais la valeur
  // wire-format est `inspected` — pas `vacant_inspected`, qui
  // est un nom de cas PHP). Cf. ADR-0046 §3.1.
  return status === "vacant_clean" || status === "inspected";
}

export function isRoomOutOfService(status: RoomStatus): boolean {
  return (
    status === "out_of_service" ||
    status === "out_of_order" ||
    status === "blocked"
  );
}

export function availableRoomActions(status: RoomStatus): RoomAction[] {
  return TRANSITIONS[status] ?? [];
}

export function canPerformRoomAction(
  status: RoomStatus,
  action: RoomAction,
): boolean {
  return availableRoomActions(status).includes(action);
}