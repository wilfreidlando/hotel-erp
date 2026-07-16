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
}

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
