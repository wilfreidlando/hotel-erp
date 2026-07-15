/**
 * Module 1 — Establishment hierarchy domain types.
 *
 * Mirrors the Laravel resources in
 * `hotel-erp-api/app/Http/Resources/Establishment/`.
 *
 * Hierarchy: Group → Brand → Establishment → Department → Terminal.
 */

import type { ISODateString, UUID } from "./common";

export type EstablishmentStatus = "draft" | "active" | "paused" | "archived";

export interface Address {
  street?: string;
  city?: string;
  postal_code?: string;
  country?: string;
  region?: string;
}

export interface Coordinates {
  lat: number;
  lng: number;
}

export interface Establishment {
  id: UUID;
  group_id: UUID;
  brand_id: UUID | null;
  name: string;
  legal_name: string | null;
  tax_id: string | null;
  country_code: string;
  timezone: string;
  currency: string;
  star_rating: number | null;
  category: string | null;
  status: EstablishmentStatus;
  address: Address | null;
  coordinates: Coordinates | null;
  check_in_time: string;
  check_out_time: string;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface Group {
  id: UUID;
  name: string;
  legal_name: string | null;
  tax_id: string | null;
  country_code: string;
  is_active: boolean;
  brands_count?: number;
  establishments_count?: number;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface Brand {
  id: UUID;
  group_id: UUID;
  name: string;
  code: string;
  description: string | null;
  logo_url: string | null;
  primary_color: string | null;
  is_active: boolean;
  establishments_count?: number;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface Department {
  id: UUID;
  establishment_id: UUID;
  name: string;
  code: string;
  description: string | null;
  parent_id: UUID | null;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type TerminalStatus = "active" | "revoked" | "lost" | "decommissioned";

export interface Terminal {
  id: UUID;
  establishment_id: UUID;
  department_id: UUID | null;
  name: string;
  type: string;
  platform: string | null;
  app_version: string | null;
  status: TerminalStatus;
  is_active: boolean;
  revoked_at: ISODateString | null;
  revocation_reason: string | null;
  last_seen_at: ISODateString | null;
  capabilities: Record<string, unknown> | null;
  registered_at: ISODateString | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreateEstablishmentInput = Omit<
  Establishment,
  "id" | "created_at" | "updated_at" | "is_active" | "coordinates"
> & {
  coordinates?: Coordinates | null;
};

export type UpdateEstablishmentInput = Partial<CreateEstablishmentInput>;

export type CreateGroupInput = Pick<Group, "name" | "country_code"> &
  Partial<Pick<Group, "legal_name" | "tax_id">>;

export type CreateBrandInput = Pick<Brand, "group_id" | "name" | "code"> &
  Partial<Pick<Brand, "description" | "logo_url" | "primary_color">>;

export type CreateDepartmentInput = Pick<Department, "establishment_id" | "name" | "code"> &
  Partial<Pick<Department, "description" | "parent_id">>;

export type RegisterTerminalInput = {
  establishment_id: UUID;
  department_id?: UUID | null;
  name: string;
  type: string;
  platform?: string | null;
  app_version?: string | null;
  capabilities?: Record<string, unknown> | null;
};
