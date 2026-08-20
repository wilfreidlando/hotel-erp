/**
 * Module 1 (Owner) — Group-level dashboard (Sprint "Chain Dashboard").
 *
 * Mirrors `hotel-erp-api/app/Http/Resources/Establishment/GroupDashboardResource.php`.
 */

import type { ISODateString, UUID } from "./common";

export interface GroupDashboardRoomStats {
  total: number;
  vacant_clean: number;
  vacant_dirty: number;
  // Chantier 16 — Vague 1 (M2-17) : les chambres en transition
  // ménage (cleaning_in_progress) sont exposées au niveau groupe
  // pour que la consolidation reflète la réalité opérationnelle. Sans
  // cette clé, le total du groupe sous-estime le nombre de chambres
  // « entre deux séjours » — un indicateur important pour le revenue
  // manager (time-to-sell réel).
  cleaning_in_progress: number;
  occupied: number;
  inspected: number;
  blocked: number;
  out_of_service: number;
  occupancy_pct: number;
}

export interface GroupDashboardEstablishment {
  id: UUID;
  name: string;
  code: string;
  country_code: string;
  currency: string;
  rooms: GroupDashboardRoomStats;
  arrivals_today: number;
  departures_today: number;
}

export interface GroupDashboardTotals {
  rooms_total: number;
  rooms_vacant_clean: number;
  rooms_vacant_dirty: number;
  rooms_cleaning_in_progress: number;
  rooms_occupied: number;
  rooms_inspected: number;
  rooms_blocked: number;
  rooms_out_of_service: number;
  rooms_occupancy_pct: number;
  arrivals_today: number;
  departures_today: number;
}

export interface GroupDashboard {
  group_id: UUID;
  group_name: string;
  as_of: ISODateString;
  establishments: GroupDashboardEstablishment[];
  totals: GroupDashboardTotals;
}
