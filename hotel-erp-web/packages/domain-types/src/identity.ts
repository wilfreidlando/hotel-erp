/**
 * Module 4 — Identity / Auth domain types.
 *
 * Mirrors the Laravel resources in
 * `hotel-erp-api/app/Http/Resources/Identity/`.
 */

import type { ISODateString, UUID } from "./common";

export interface UserRoleBinding {
  id: UUID;
  role_id: UUID;
  role_slug: string | null;
  role_name: string | null;
  establishment_id: UUID | null;
  department_id: UUID | null;
  is_active: boolean;
  granted_at: ISODateString | null;
  expires_at: ISODateString | null;
  revoked_at: ISODateString | null;
}

export interface UserEstablishmentBinding {
  id: UUID;
  name: string;
  role: string | null;
  active: boolean;
}

export interface User {
  id: UUID;
  email: string;
  name: string;
  locale: string;
  is_platform_admin: boolean;
  /** Active group context (ADR-0031). `null` for users with no
   *  group-level rattachement (pure establishment or platform staff).
   *  Optional for backward compat with fixtures that predate
   *  the field — the backend always returns it from
   *  `User::groupContextId()` since the UserResource update. */
  group_id?: UUID | null;
  vendor_role?: VendorRoleValue | null;
  mfa_enabled: boolean;
  email_verified_at: ISODateString | null;
  last_login_at: ISODateString | null;
  last_login_ip: string | null;
  roles?: UserRoleBinding[];
  establishments?: UserEstablishmentBinding[];
  created_at: ISODateString | null;
  updated_at: ISODateString | null;
}

/** Result of a successful login — the response embeds `meta.token`. */
export interface LoginSuccess {
  user: User;
  token: string;
  session?: Session;
}

/** When MFA is required, the login endpoint returns a 202 with this body. */
export interface MfaChallengeRequired {
  mfa_required: true;
  challenge_token: string;
  expires_in: number;
}

/** Active session — used by /auth/me and /sessions. */
export interface Session {
  id: UUID;
  user_id: UUID;
  device_name: string | null;
  ip_address: string | null;
  user_agent: string | null;
  last_used_at: ISODateString | null;
  expires_at: ISODateString;
  created_at: ISODateString;
  is_current?: boolean;
  is_active?: boolean;
  login_at?: ISODateString | null;
  last_activity_at?: ISODateString | null;
}

// ---- Vendor roles (Sprint 6B-2) -------------------------------------------
//
// Chantier 26 : ces valeurs ne correspondaient à aucun cas réel de
// l'enum PHP `VendorRole` (`sales`/`support`/`finance`/`engineering`
// n'existent pas côté backend — les vraies valeurs sont
// `commercial_editor`/`support_platform`/`finance_editor`/
// `engineering_platform`). Changer le rôle d'un membre d'équipe vers
// tout autre chose que `super_admin` échouait donc systématiquement
// en 422 (« The selected vendor role is invalid ») — masqué jusqu'ici
// par un bug de session distinct (permissions jamais réappliquées à
// la reprise d'une session existante) qui gardait les boutons
// « Modifier » invisibles en pratique.

export type VendorRoleValue =
  | "super_admin"
  | "commercial_editor"
  | "support_platform"
  | "finance_editor"
  | "engineering_platform";

export const VENDOR_ROLE_VALUES: VendorRoleValue[] = [
  "super_admin",
  "commercial_editor",
  "support_platform",
  "finance_editor",
  "engineering_platform",
];

export const VENDOR_ROLE_LABEL: Record<VendorRoleValue, string> = {
  super_admin: "Super administrateur",
  commercial_editor: "Commercial éditeur",
  support_platform: "Support plateforme",
  finance_editor: "Finance éditeur",
  engineering_platform: "Ingénierie plateforme",
};

export const VENDOR_ROLE_DESCRIPTION: Record<VendorRoleValue, string> = {
  super_admin: "Accès complet — gestion de l'équipe, billing, support, technique.",
  commercial_editor: "Groupes clients, pipeline, indicateurs business (MRR, ARR), démos. Pas d'accès support.",
  support_platform: "Tickets clients, journal d'audit d'exploitation. Accès support.",
  finance_editor: "Souscriptions, facturation SaaS, relances, export comptable, suspension pour impayé.",
  engineering_platform: "Journal d'audit technique, diagnostic. Pas d'accès billing.",
};

/** Rôle plateforme réel rattaché (RBAC, `user_roles`) — SA-É13. Peut
 *  être un rôle catalogue OU personnalisé ; `null` quand aucun
 *  rattachement RBAC n'a encore été synchronisé (ne devrait pas
 *  arriver pour un membre actif). */
export interface PlatformStaffRole {
  id: UUID;
  slug: string;
  name: string;
  is_custom: boolean;
}

/** Vendor staff member (Sprint 6B-2) — same shape as `User` but
 *  guaranteed to have `is_platform_admin = true`. Returned by the
 *  `/platform/team` endpoint.
 *
 *  SA-É13 : `vendor_role` devient `null` pour un membre détenant un
 *  rôle personnalisé plateforme (composé sur `/platform/roles`) —
 *  colonne legacy, non pertinente hors catalogue (ADR-0037 §3.1).
 *  `platform_role` porte le rattachement RBAC réel, catalogue ou
 *  personnalisé, dans tous les cas. */
export interface VendorStaffMember {
  id: UUID;
  email: string;
  name: string;
  locale: string;
  vendor_role: VendorRoleValue | null;
  vendor_role_label: string | null;
  platform_role: PlatformStaffRole | null;
  mfa_enabled: boolean;
  last_login_at: ISODateString | null;
  last_login_ip: string | null;
  email_verified_at: ISODateString | null;
  created_at: ISODateString | null;
}

/** SA-É13 : soit un rôle catalogue (`vendor_role`), soit un rôle
 *  personnalisé plateforme (`role_id`) — jamais les deux. */
export type InviteVendorStaffArgs = {
  email: string;
  name: string;
  password: string;
  locale?: string | null;
} & ({ vendor_role: VendorRoleValue; role_id?: never } | { vendor_role?: never; role_id: UUID });

export type UpdateVendorStaffArgs = {
  name?: string;
  locale?: string;
} & ({ vendor_role: VendorRoleValue; role_id?: never } | { vendor_role?: never; role_id: UUID });

/** API response shape: `data` wraps the User, `meta` carries the token. */
export type LoginResponse = {
  data: User;
  meta: {
    token: string;
    session?: Session;
    request_id?: string;
    server_time?: ISODateString;
  };
};

export interface MfaSetupResponse {
  secret: string;
  otpauth_url: string;
  qr_code_url?: string;
}

export interface MfaRecoveryCodesResponse {
  recovery_codes: string[];
}

// ---- Role catalogue ----------------------------------------------------
//
// Mirrors `hotel-erp-api/app/Http/Resources/Identity/RoleResource.php`.
// Roles are tenant-scoped through `UserRole` pivot rows; the catalogue
// itself is global.

export interface RolePermission {
  id: UUID;
  slug: string;
  name: string;
  group: string | null;
}

export interface Role {
  id: UUID;
  slug: string;
  name: string;
  description: string | null;
  is_system: boolean;
  /**
   * ADR-0059/D-076 — only the admin role of each portal. Any other
   * system role can be edited: the backend transparently forks a
   * personalized copy on first edit, never mutating the shared
   * catalog row.
   */
  is_protected: boolean;
  priority: number;
  metadata: Record<string, unknown> | null;
  permissions: RolePermission[];
  created_at: ISODateString;
  updated_at: ISODateString;
}

/**
 * D-021 §3 — retrait d'une permission du set effectif d'un
 * `user_role` précis (ADR-0032). Un override ne fait jamais que
 * RETIRER une permission déjà accordée par le rôle — jamais en
 * ajouter une au-delà.
 */
export interface PermissionOverride {
  id: UUID;
  user_id: UUID;
  user_role_id: UUID;
  permission_id: UUID;
  permission?: { id: UUID; slug: string; name: string } | null;
  reason: string | null;
  granted_by: UUID | null;
  granted_at: ISODateString | null;
  revoked_at: ISODateString | null;
  revoked_by: UUID | null;
}

/** Wire format for `POST /api/v1/users/{userId}/roles` (AssignRoleRequest). */
export interface AssignRoleInput {
  user_id: UUID;
  role_id: UUID;
  /** Required by backend — assigned within an establishment scope. */
  establishment_id: UUID;
  department_id?: UUID | null;
  expires_at?: ISODateString | null;
  metadata?: Record<string, unknown> | null;
}

/** Revoke a role binding via `DELETE /api/v1/users/{userId}/roles/{userRoleId}`.
 *  The `user_role_id` lives in the URL — the body only carries the
 *  optional `reason`. */
export interface RevokeRoleInput {
  reason?: string | null;
}

// ---- Invitations -------------------------------------------------------
//
// Mirrors `hotel-erp-api/app/Http/Resources/Identity/InvitationResource.php`.
// The accept flow lives on the public `/auth/invitations/accept` endpoint —
// `AuthClient.acceptInvitation` (handled at login time).

export type InvitationStatus =
  | "pending"
  | "accepted"
  | "revoked"
  | "expired";

export interface Invitation {
  id: UUID;
  establishment_id: UUID;
  role_id: UUID;
  role_slug: string | null;
  role_name: string | null;
  email: string;
  name: string | null;
  /** User ID who issued the invitation (admin). */
  invited_by: UUID | null;
  expires_at: ISODateString | null;
  accepted_at: ISODateString | null;
  accepted_by_user_id: UUID | null;
  revoked_at: ISODateString | null;
  revoked_reason: string | null;
  locale: string;
  /** Derived in the resource — single source of truth. */
  is_pending: boolean;
  is_accepted: boolean;
  is_revoked: boolean;
  is_expired: boolean;
  created_at: ISODateString;
}

/** Wire format for `POST /api/v1/invitations` (InviteUserRequest). */
export interface CreateInvitationInput {
  email: string;
  name?: string | null;
  /** Required by backend (resolved server-side from user's headers in V2). */
  establishment_id: UUID;
  role_id: UUID;
  locale?: string | null;
  /** TTL in hours (1-168). Backend defaults to 72. */
  ttl_hours?: number | null;
}

/** Wire format for `DELETE /api/v1/invitations/{id}`. */
export interface RevokeInvitationInput {
  reason?: string | null;
}

// ---- Audit log --------------------------------------------------------
//
// Mirrors `hotel-erp-api/app/Http/Resources/Identity/AuditLogResource.php`
// (Sprint 1C). The underlying `audit_logs` table is append-only (no
// `updated_at`, no `deleted_at`) per ADR-0007.

/** A `created`, `updated`, `deleted`, or domain event name. */
export type AuditAction = string;

export interface AuditLog {
  id: UUID;
  action: AuditAction;
  /** Polymorphic target. Backend fully-qualified class name. */
  auditable_type: string;
  auditable_id: UUID;
  /** Null when the audited event is tenant-agnostic (e.g. platform admin action). */
  establishment_id: UUID | null;
  /** Null for system events (cron jobs, seeded actions). */
  actor_id: UUID | null;
  /**
   * Nom lisible de l'acteur — jamais l'UUID technique à l'écran
   * (règle « aucun élément technique visible »). `null` pour un
   * événement système ou un compte depuis supprimé.
   */
  actor_name: string | null;
  /** Physical device for offline-then-synced actions. */
  terminal_id: UUID | null;
  old_values: Record<string, unknown> | null;
  new_values: Record<string, unknown> | null;
  ip_address: string | null;
  user_agent: string | null;
  /** Correlates with the server's `X-Request-Id` header (ADR-0001). */
  request_id: UUID | null;
  /** ISO-8601 UTC. */
  created_at: ISODateString;
}

/**
 * Back-compat alias — earlier drafts exposed `AuditLogEntry`.
 * The canonical name is {@link AuditLog}.
 */
export type AuditLogEntry = AuditLog;
