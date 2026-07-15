/**
 * App-level API client wrapper.
 *
 * Why we wrap `@hotel-erp/api-client` instead of importing it directly:
 * - injects the auth token from the local session store
 * - injects the active locale
 * - exposes a stable surface for hooks and components
 * - keeps the network concerns (timeouts, request id) in one place
 *
 * Architecture (Vol.3 §10.2):
 *
 *   components/pages
 *        ↓ useQuery / useMutation (TanStack Query)
 *   hooks (queries / mutations)
 *        ↓
 *   repositories (lib/repositories/)            ← swap online/offline here
 *        ↓
 *   this file (lib/api-client.ts)               ← singleton facade
 *        ↓
 *   packages/api-client — module clients        ← one per bounded context
 *        ↓
 *   HttpClient (transport)
 *        ↓
 *   Laravel API
 */

import { HotelErpClient, ApiError } from "@hotel-erp/api-client";

const TOKEN_STORAGE_KEY = "hotel-erp.auth.token";
const USER_STORAGE_KEY = "hotel-erp.auth.user";
const ESTABLISHMENT_STORAGE_KEY = "hotel-erp.auth.establishment_id";
const LOCALE_STORAGE_KEY = "hotel-erp.auth.locale";

/** Browser-side session token store. Mirrored to localStorage so a hard
 *  refresh keeps the user signed in. */
const tokenStore: { value: string | null } = { value: null };
const localeStore: { value: string } = { value: "fr" };
const establishmentStore: { value: string | null } = { value: null };

function readStoredToken(): string | null {
  if (typeof window === "undefined") return null;
  try {
    return window.localStorage.getItem(TOKEN_STORAGE_KEY);
  } catch {
    return null;
  }
}

function readStoredLocale(): string {
  if (typeof window === "undefined") return "fr";
  try {
    return window.localStorage.getItem(LOCALE_STORAGE_KEY) ?? "fr";
  } catch {
    return "fr";
  }
}

function readStoredEstablishment(): string | null {
  if (typeof window === "undefined") return null;
  try {
    return window.localStorage.getItem(ESTABLISHMENT_STORAGE_KEY);
  } catch {
    return null;
  }
}

export function setAuthToken(token: string | null): void {
  tokenStore.value = token;
  if (typeof window === "undefined") return;
  try {
    if (token) {
      window.localStorage.setItem(TOKEN_STORAGE_KEY, token);
    } else {
      window.localStorage.removeItem(TOKEN_STORAGE_KEY);
      window.localStorage.removeItem(USER_STORAGE_KEY);
      window.localStorage.removeItem(ESTABLISHMENT_STORAGE_KEY);
    }
  } catch {
    // localStorage may be unavailable (private mode); we still hold it in memory.
  }
  // Push the new token to the live singleton, if any.
  if (singleton) singleton.setToken(token);
}

export function getAuthToken(): string | null {
  if (tokenStore.value === null) {
    tokenStore.value = readStoredToken();
  }
  return tokenStore.value;
}

export function setActiveLocale(locale: string): void {
  localeStore.value = locale;
  if (typeof window !== "undefined") {
    try {
      window.localStorage.setItem(LOCALE_STORAGE_KEY, locale);
    } catch {
      // ignore
    }
  }
  if (singleton) singleton.setLocale(locale);
}

export function getActiveLocale(): string {
  if (!localeStore.value) {
    localeStore.value = readStoredLocale();
  }
  return localeStore.value;
}

/** Set the active establishment (drives `X-Establishment-Id` and tenant routing). */
export function setActiveEstablishment(id: string | null): void {
  establishmentStore.value = id;
  if (typeof window !== "undefined") {
    try {
      if (id) {
        window.localStorage.setItem(ESTABLISHMENT_STORAGE_KEY, id);
      } else {
        window.localStorage.removeItem(ESTABLISHMENT_STORAGE_KEY);
      }
    } catch {
      // ignore
    }
  }
  if (singleton) singleton.setEstablishment(id);
}

export function getActiveEstablishment(): string | null {
  if (establishmentStore.value === null) {
    establishmentStore.value = readStoredEstablishment();
  }
  return establishmentStore.value;
}

export function readStoredUser<T>(): T | null {
  if (typeof window === "undefined") return null;
  try {
    const raw = window.localStorage.getItem(USER_STORAGE_KEY);
    return raw ? (JSON.parse(raw) as T) : null;
  } catch {
    return null;
  }
}

export function writeStoredUser<T>(user: T | null): void {
  if (typeof window === "undefined") return;
  try {
    if (user) {
      window.localStorage.setItem(USER_STORAGE_KEY, JSON.stringify(user));
    } else {
      window.localStorage.removeItem(USER_STORAGE_KEY);
    }
  } catch {
    // ignore
  }
}

let singleton: HotelErpClient | null = null;

/**
 * Returns the shared `HotelErpClient` instance. The singleton is
 * created on first access and re-used across the app.
 *
 * The first access hydrates the client with:
 *   - the auth token from localStorage,
 *   - the active locale (FR by default),
 *   - the active establishment id from localStorage.
 *
 * Subsequent accesses use the cached singleton. Call `resetApiClient()`
 * after logout to force a fresh client on next use.
 */
export function getApiClient(): HotelErpClient {
  if (!singleton) {
    singleton = new HotelErpClient({
      token: getAuthToken(),
      locale: getActiveLocale(),
      extraHeaders: getActiveEstablishment()
        ? { "X-Establishment-Id": getActiveEstablishment() as string }
        : {},
    });
  }
  return singleton;
}

/** Reset the singleton — call after logout to force a fresh client on next use. */
export function resetApiClient(): void {
  singleton = null;
}

export { ApiError };
export type { HotelErpClient } from "@hotel-erp/api-client";
