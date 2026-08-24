/**
 * Module 1 — Establishment hierarchy domain types.
 *
 * Mirrors the Laravel resources in
 * `hotel-erp-api/app/Http/Resources/Establishment/`.
 *
 * Hierarchy: Group → Brand → Establishment → Department → Terminal.
 *
 * Source of truth (per engagement rules): the backend. Field names and
 * nullable modifiers mirror the wire format.
 */

import type { ISODateString, UUID } from "./common";

/**
 * Statuts réels d'un établissement — alignés sur le backend
 * `Establishment::STATUS_*` (constantes Laravel). Chantier 16 (17 août
 * 2026) : `pending_validation` et `rejected` ajoutés à la liste — le
 * client API les renvoyait déjà mais le type partagé ne les exposait
 * pas, source de couplage et de drift. La source de vérité reste le
 * backend ; ce type est la projection TypeScript.
 */
export type EstablishmentStatus =
  | "draft"
  | "pending_validation"
  | "active"
  | "paused"
  | "archived"
  | "rejected";

/**
 * Status of a hotel `Group` (commercial/legal entity).
 *
 * Namespaced with `Hotel` prefix to avoid collision with the SaaS
 * tenant group in `platform.ts`.
 */
export type HotelGroupStatus = "active" | "paused" | "archived";

/** Status of a hotel `Brand` under a hotel group. */
export type HotelBrandStatus = "active" | "paused" | "archived";

export type EstablishmentCategory =
  | "hotel"
  | "residence"
  | "resort"
  | "motel"
  | "auberge"
  | "apartment";

export interface Address {
  street?: string | null;
  city?: string | null;
  postal_code?: string | null;
  country?: string | null;
  region?: string | null;
}

export interface Coordinates {
  lat: number;
  lng: number;
}

/** Free-form JSONB charter for visual brand identity. */
export interface BrandCharter {
  logo_url?: string | null;
  primary_color?: string | null;
  secondary_color?: string | null;
  [key: string]: unknown;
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
  category: EstablishmentCategory | null;
  status: EstablishmentStatus;
  address: Address | null;
  coordinates: Coordinates | null;
  check_in_time: string;
  check_out_time: string;
  settings: Record<string, unknown> | null;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface Group {
  id: UUID;
  name: string;
  legal_name: string | null;
  tax_id: string | null;
  country_code: string | null;
  status: HotelGroupStatus;
  settings: Record<string, unknown> | null;
  /** Computed via `withCount('brands')` — present on `index`/`show`. */
  brands_count?: number;
  /** Computed via `withCount('establishments')` — present on `index`/`show`. */
  establishments_count?: number;
  /** Eager-loaded brands (only on `show`). */
  brands?: Brand[];
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface Brand {
  id: UUID;
  group_id: UUID;
  name: string;
  code: string | null;
  description: string | null;
  charter: BrandCharter | null;
  status: HotelBrandStatus;
  /** Derived in resource from `status === 'active'`. */
  is_active: boolean;
  /** Computed via `withCount('establishments')`. */
  establishment_count?: number;
  /** Group loaded on `show`. */
  group?: GroupSummary | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface GroupSummary {
  id: UUID;
  name: string;
  legal_name: string | null;
}

export interface Department {
  id: UUID;
  establishment_id: UUID;
  name: string;
  code: string;
  description: string | null;
  parent_id: UUID | null;
  is_operational: boolean;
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

/**
 * Payload to `POST /api/v1/establishments`.
 *
 * The backend injects `group_id` from the `X-Group-Id` header or the
 * user's active establishment (see CreateEstablishmentInput factory)
 * — the frontend does not need to set it. `check_in_time` and
 * `check_out_time` default server-side to 15:00 and 11:00
 * respectively.
 */
export type CreateEstablishmentInput = {
  name: string;
  legal_name?: string | null;
  tax_id?: string | null;
  country_code: string;
  timezone: string;
  currency: string;
  star_rating?: number | null;
  category?: EstablishmentCategory | null;
  brand_id?: UUID | null;
  address?: Address | null;
  coordinates?: Coordinates | null;
  check_in_time?: string;
  check_out_time?: string;
  settings?: Record<string, unknown> | null;
};

/** Payload to `PATCH /api/v1/establishments/{id}` — every field optional. */
export type UpdateEstablishmentInput = Partial<CreateEstablishmentInput> & {
  status?: EstablishmentStatus;
};

/** Payload to `POST /api/v1/groups` — mirrors `CreateGroupRequest`. */
export type CreateGroupInput = {
  name: string;
  legal_name?: string | null;
  tax_id?: string | null;
  country_code?: string | null;
  settings?: Record<string, unknown> | null;
};

/** Payload to `PATCH /api/v1/groups/{id}` — `status` transitions available. */
export type UpdateGroupInput = Partial<CreateGroupInput> & {
  status?: HotelGroupStatus;
};

/** Payload to `POST /api/v1/brands` — mirrors `CreateBrandRequest`. */
export type CreateBrandInput = {
  group_id: UUID;
  name: string;
  code?: string | null;
  description?: string | null;
  charter?: BrandCharter | null;
};

/** Payload to `PATCH /api/v1/brands/{id}`. */
export type UpdateBrandInput = Partial<CreateBrandInput> & {
  status?: HotelBrandStatus;
};

export type CreateDepartmentInput = {
  establishment_id: UUID;
  name: string;
  code: string;
  description?: string | null;
  parent_id?: UUID | null;
  is_operational?: boolean;
};

export type RegisterTerminalInput = {
  establishment_id: UUID;
  department_id?: UUID | null;
  name: string;
  type: string;
  platform?: string | null;
  app_version?: string | null;
  capabilities?: Record<string, unknown> | null;
};

/** Back-compat alias — older screens reference `CreateTerminalInput`. */
export type CreateTerminalInput = RegisterTerminalInput;

// ---- RBAC (étape 1 fondation rôles, 17 août 2026) ----------------
// Types partagés par les trois scopes (plateforme, groupe, établissement).
// Le composant `<RoleComposer>` côté front consomme ces shapes — voir
// ADR-0037 §3.5 (un composant partagé, monté séparément sur les
// trois portails). Les valeurs concrètes des `id`/`slug` diffèrent
// d'un scope à l'autre, mais la structure est identique.

export interface EstablishmentRole {
  id: string;
  slug: string;
  name: string;
  description: string | null;
  is_system: boolean;
  /** ADR-0059/D-076 — uniquement le rôle admin (directeur/administrateur). */
  is_protected: boolean;
  /** Chantier 26 : IDs des permissions du rôle, éager-chargés par
   *  `GET establishment/roles` — évite un GET par rôle côté front. */
  permissions?: { id: string }[];
}

/** Forme d'une permission catalogue côté front. Source backend :
 *  `Permission` enum (snake_case values). */
export interface EstablishmentRolePermission {
  id: string;
  slug: string;
  name: string;
  group: string;
  description: string | null;
  is_sensitive: boolean;
}
