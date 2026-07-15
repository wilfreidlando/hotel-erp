/**
 * Module 4 — Identity / Auth domain types.
 *
 * Mirrors the Laravel resources in
 * `hotel-erp-api/app/Http/Resources/Identity/`.
 */

import type { ISODateString, UUID } from "./common";

export interface UserEstablishmentMembership {
  id: UUID;
  name: string;
  role: string;
  department_id: UUID | null;
  active: boolean;
}

export interface User {
  id: UUID;
  email: string;
  name: string;
  locale: string;
  is_platform_admin: boolean;
  mfa_enabled: boolean;
  last_login_at: ISODateString | null;
  establishments?: UserEstablishmentMembership[];
}

/** Result of a successful login. */
export interface AuthSession {
  user: User;
  /** Sanctum personal access token — pass as `Authorization: Bearer …`. */
  token: string;
  /** ISO-8601 expiration. */
  expires_at: string;
}

/** When the server requires MFA — login returns this instead of `AuthSession`. */
export interface MfaChallengeRequired {
  mfa_required: true;
  challenge_token: string;
  user_email: string;
}

export type LoginResult = AuthSession | MfaChallengeRequired;

export interface MfaSetupResponse {
  secret: string;
  otpauth_url: string;
  qr_code_url: string;
}

export interface MfaRecoveryCodesResponse {
  recovery_codes: string[];
}
