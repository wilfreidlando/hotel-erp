/**
 * Room category domain types (Module 3).
 *
 * Mirrors the Laravel resources in
 * `hotel-erp-api/app/Http/Resources/RoomCategory/`.
 *
 * Note: "room category" is the commercial type (Standard, Deluxe, Suite).
 * A room is *assigned* to a category via `Room.room_category_id`.
 */

import type { ISODateString, UUID } from "./common";

export type RoomCategoryStatus = "active" | "inactive" | "draft";

export interface RoomCategoryPhoto {
  id: UUID;
  room_category_id: UUID;
  /** S3 / MinIO URL. Always served through the API's image endpoint. */
  url: string;
  caption: string | null;
  order: number;
  created_at: ISODateString;
}

export interface RoomCategoryEquipment {
  id: UUID;
  name: string;
  quantity: number;
}

export interface RoomCategory {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  description: string | null;
  /** Marketing blurb — shown on the booking engine. */
  commercial_description: string | null;
  max_occupancy: number;
  max_adults: number;
  max_children: number;
  base_rate: string;
  extra_person_rate: string;
  child_rate: string;
  currency: string;
  size_sqm: string | null;
  /** Default bed type for rooms of this category. */
  default_view: string;
  view_types: string[];
  /** Derived — number of rooms of this category with status `assignable`. */
  available_rooms: number;
  /** Derived — total number of rooms assigned to this category. */
  total_rooms: number;
  /** Last Lamport sequence — used for LWW offline sync. */
  lamport_seq: number;
  status: RoomCategoryStatus;
  photos: RoomCategoryPhoto[];
  equipment: RoomCategoryEquipment[];
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreateRoomCategoryInput = {
  establishment_id: UUID;
  code: string;
  name: string;
  description?: string | null;
  commercial_description?: string | null;
  max_occupancy: number;
  max_adults: number;
  max_children: number;
  base_rate: number;
  extra_person_rate?: number;
  child_rate?: number;
  currency: string;
  size_sqm?: number | null;
  default_view?: string;
  view_types?: string[];
  status?: RoomCategoryStatus;
};

export type UpdateRoomCategoryInput = Partial<CreateRoomCategoryInput>;
