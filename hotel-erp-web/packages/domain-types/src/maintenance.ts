/**
 * Module 16 — Maintenance ticket domain types.
 *
 * Mirrors the Laravel resources in
 * `hotel-erp-api/app/Http/Resources/Maintenance/`.
 */

import type { ISODateString, UUID } from "./common";
import type { RoomStatus } from "./room";

export type MaintenanceTicketStatus =
  | "OPEN"
  | "IN_PROGRESS"
  | "RESOLVED"
  | "CLOSED"
  | "CANCELLED";

export type MaintenancePriority = "LOW" | "NORMAL" | "HIGH" | "URGENT";

export interface MaintenanceTicket {
  id: UUID;
  room_id: UUID;
  establishment_id: UUID;
  status: MaintenanceTicketStatus;
  priority: MaintenancePriority;
  /**
   * Chantier 16 — Vague 2 (M16-3 / M2-14) : la criticité d'un
   * ticket est un booléen strict. `true` signifie que la chambre
   * doit être bloquée à la vente (sécurité, hygiène, dégât des
   * eaux non confiné, panne électrique majeure). `false` est le
   * cas par défaut — la majorité des tickets maintenance
   * (ampoule grillée, télécommande HS, etc.) ne bloquent pas la
   * chambre.
   */
  is_critical: boolean;
  category: string | null;
  title: string;
  description: string;
  opened_by_user_id: UUID;
  assigned_to_user_id: UUID | null;
  closed_by_user_id: UUID | null;
  opened_at: ISODateString;
  resolved_at: ISODateString | null;
  closed_at: ISODateString | null;
  resolution_note: string | null;
  /**
   * Chantier 16 — Vague 2 (audit UI 17 août 2026) : valeurs
   * métier de la chambre associée, pour l'affichage UI. L'UUID
   * `room_id` reste disponible pour les actions de navigation,
   * mais l'UI doit afficher « Chambre 205» (et non `room_id.slice(0, 8)`).
   * Un identifiant interne n'est pas un libellé hôtelier.
   */
  room_number?: string | null;
  room_building?: string | null;
  room_floor?: number | null;
}

export interface MaintenanceTicketWithRoom extends MaintenanceTicket {
  room_number: string;
  room_status: RoomStatus;
}

export interface OpenMaintenanceTicketInput {
  room_id: UUID;
  priority?: MaintenancePriority;
  category?: string | null;
  title: string;
  description: string;
  assigned_to_user_id?: UUID | null;
  /**
   * Chantier 16 — Vague 2 (M16-3 / M2-14) : la criticité d'une
   * panne est un booléen strict, jamais null. À `true`, le ticket
   * bloque la chambre à la vente (M16-3). À `false` (par
   * défaut), la chambre reste vendable — la ticket existe, a une
   * priorité, est traçable, mais ne bloque pas.
   */
  is_critical?: boolean;
  /**
   * Date de retour prévisionnelle — exigée par le serveur quand
   * `is_critical` est vrai (règle de blocage de chambre, Vol.1
   * §Module 2). Chantier 5, Lot 5.
   */
  expected_return_date?: string | null;
  /**
   * Id généré côté client (UUIDv7) pour un ticket ouvert hors-ligne
   * — la ligne locale optimiste et la ligne serveur doivent partager
   * le même id (chantier 5, Lot 5, ADR-0050 §2.7).
   */
  id?: UUID;
  idempotency_key?: string;
}

export interface CloseMaintenanceTicketInput {
  resolution_note?: string | null;
}
