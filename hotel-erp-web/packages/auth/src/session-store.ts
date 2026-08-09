/**
 * Encrypted-at-rest session store (zero-dep, AES-GCM via WebCrypto).
 *
 * Replaces the plaintext localStorage token storage in
 * `apps/app/lib/api-client.ts` (ADR-0014 §3.5).
 *
 * ## Encryption
 * - AES-GCM 256-bit
 * - Key derived via PBKDF2 (100k iters, SHA-256) from `app_secret + establishment_id`
 * - 12-byte random IV per write
 * - Stored in localStorage under `hotel-erp:session:v1`
 *
 * The app_secret is a build-time constant — defeats passive devtools
 * access; NOT a substitute for server-side hardening.
 */

import * as React from "react";
import { type Session, buildSession, isExpired } from "./session";

const STORAGE_KEY = "hotel-erp:session:v1";
const APP_SECRET = "hotel-erp.v1.app-secret";
const PBKDF2_SALT = new TextEncoder().encode("hotel-erp.v1.salt");
const ENC_PREFIX = "v1.";

const encoder = new TextEncoder();
const decoder = new TextDecoder();

function getSubtle(): SubtleCrypto | null {
  if (typeof globalThis === "undefined") return null;
  const c = globalThis.crypto;
  return c && "subtle" in c ? c.subtle : null;
}

function toBase64(buf: ArrayBuffer): string {
  const bytes = new Uint8Array(buf);
  let s = "";
  for (let i = 0; i < bytes.length; i++) s += String.fromCharCode(bytes[i]!);
  return btoa(s);
}

function fromBase64(b64: string): ArrayBuffer {
  const s = atob(b64);
  const bytes = new Uint8Array(s.length);
  for (let i = 0; i < s.length; i++) bytes[i] = s.charCodeAt(i);
  return bytes.buffer;
}

async function deriveKey(salt: string): Promise<CryptoKey> {
  const subtle = getSubtle();
  if (!subtle) throw new Error("SubtleCrypto unavailable");
  const base = await subtle.importKey(
    "raw",
    encoder.encode(`${APP_SECRET}:${salt}`),
    "PBKDF2",
    false,
    ["deriveKey"],
  );
  return subtle.deriveKey(
    { name: "PBKDF2", salt: PBKDF2_SALT, iterations: 100_000, hash: "SHA-256" },
    base,
    { name: "AES-GCM", length: 256 },
    false,
    ["encrypt", "decrypt"],
  );
}

interface EncryptedBlob {
  v: 1;
  salt: string;
  iv: string;
  ct: string;
}

async function encrypt(session: Session): Promise<string> {
  const subtle = getSubtle();
  if (!subtle) return JSON.stringify(session);
  const salt = session.establishmentId ?? session.user.id;
  const key = await deriveKey(salt);
  const iv = crypto.getRandomValues(new Uint8Array(12));
  const ct = await subtle.encrypt(
    { name: "AES-GCM", iv },
    key,
    encoder.encode(JSON.stringify(session)),
  );
  const blob: EncryptedBlob = {
    v: 1,
    salt,
    iv: toBase64(iv.buffer),
    ct: toBase64(ct),
  };
  return ENC_PREFIX + JSON.stringify(blob);
}

async function decrypt(stored: string): Promise<Session | null> {
  try {
    if (!stored || stored.length === 0) return null;
    if (!stored.startsWith(ENC_PREFIX)) {
      if (stored === "null" || stored === "undefined") return null;
      return JSON.parse(stored) as Session;
    }
    const subtle = getSubtle();
    if (!subtle) return null;
    const blob = JSON.parse(stored.slice(ENC_PREFIX.length)) as EncryptedBlob;
    if (blob.v !== 1) return null;
    const key = await deriveKey(blob.salt);
    const iv = new Uint8Array(fromBase64(blob.iv));
    const ct = fromBase64(blob.ct);
    const pt = await subtle.decrypt({ name: "AES-GCM", iv }, key, ct);
    return JSON.parse(decoder.decode(pt)) as Session;
  } catch {
    return null;
  }
}

function loadPlaintext(): Session | null {
  if (typeof window === "undefined") return null;
  try {
    const raw = window.localStorage.getItem(STORAGE_KEY);
    if (!raw || raw.length === 0) return null;
    if (raw === "null" || raw === "undefined") return null;
    return JSON.parse(raw) as Session;
  } catch {
    return null;
  }
}

function savePlaintext(session: Session): void {
  if (typeof window === "undefined") return;
  try {
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(session));
  } catch {
    // ignore
  }
}

let storeState: { session: Session | null; hydrated: boolean } = {
  session: null,
  hydrated: false,
};
const storeListeners = new Set<() => void>();
function emit(): void {
  for (const l of storeListeners) l();
}

export async function hydrateSession(): Promise<Session | null> {
  const subtle = getSubtle();
  let s: Session | null = null;
  if (typeof window === "undefined") {
    storeState = { session: null, hydrated: true };
    return null;
  }
  try {
    if (!subtle) {
      s = loadPlaintext();
    } else {
      const raw = window.localStorage.getItem(STORAGE_KEY);
      if (raw && raw.length > 0) s = await decrypt(raw);
    }
  } catch {
    s = null;
  }
  storeState = s && !isExpired(s)
    ? { session: s, hydrated: true }
    : { session: null, hydrated: true };
  emit();
  return s ?? null;
}

export async function persistSession(
  input: Parameters<typeof buildSession>[0],
): Promise<Session> {
  const session = buildSession(input);
  const subtle = getSubtle();
  if (!subtle) {
    savePlaintext(session);
  } else {
    const enc = await encrypt(session);
    try {
      window.localStorage.setItem(STORAGE_KEY, enc);
    } catch {
      // ignore
    }
  }
  storeState = { session, hydrated: true };
  emit();
  return session;
}

export async function clearPersistedSession(): Promise<void> {
  if (typeof window !== "undefined") {
    try {
      window.localStorage.removeItem(STORAGE_KEY);
    } catch {
      // ignore
    }
  }
  storeState = { session: null, hydrated: true };
  emit();
}

/**
 * Switch the active establishment on a live session and persist the
 * choice. Used by the EstablishmentSwitcher in the topbar.
 *
 * Returns the new Session value (or the original when called
 * server-side / without storage).
 */
export async function updateActiveEstablishment(
  session: Session,
  establishmentId: string | null,
): Promise<Session> {
  const next: Session = { ...session, establishmentId };
  const subtle = getSubtle();
  if (typeof window !== "undefined") {
    try {
      if (!subtle) {
        savePlaintext(next);
      } else {
        const enc = await encrypt(next);
        window.localStorage.setItem(STORAGE_KEY, enc);
      }
    } catch {
      // ignore — in-memory state still flips
    }
  }
  storeState = { session: next, hydrated: true };
  emit();
  return next;
}

/**
 * Switch the active group on a live session and persist the choice.
 *
 * The group portal never has a non-null groupId (the middleware
 * `EnsureGroupContext` would reject the request). The (backoffice)
 * portal normally has a non-null groupId only when the user holds a
 * group role — which is allowed by [permissions A18](../docs/02-architecture/permissions.md#9-consultation-inter-établissements):
 * a user can sit in both, but must work in one context at a time.
 */
export async function updateActiveGroup(
  session: Session,
  groupId: string | null,
): Promise<Session> {
  const next: Session = { ...session, groupId };
  const subtle = getSubtle();
  if (typeof window !== "undefined") {
    try {
      if (!subtle) {
        savePlaintext(next);
      } else {
        const enc = await encrypt(next);
        window.localStorage.setItem(STORAGE_KEY, enc);
      }
    } catch {
      // ignore — in-memory state still flips
    }
  }
  storeState = { session: next, hydrated: true };
  emit();
  return next;
}

export function useSession(): { session: Session | null; hydrated: boolean } {
  return React.useSyncExternalStore(
    (cb) => {
      storeListeners.add(cb);
      return () => {
        storeListeners.delete(cb);
      };
    },
    () => storeState,
    () => storeState,
  );
}
