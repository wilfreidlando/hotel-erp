/**
 * App-level API client wrapper.
 *
 * Why we wrap `@hotel-erp/api-client` instead of importing it directly:
 * - injects the auth token from the local session store
 * - injects the active locale
 * - exposes a stable surface for hooks and components
 * - keeps the network concerns (timeouts, request id) in one place
 */

import { HotelErpClient, ApiError } from "@hotel-erp/api-client";

const TOKEN_STORAGE_KEY = "hotel-erp.auth.token";
const USER_STORAGE_KEY = "hotel-erp.auth.user";

/** Browser-side session token store. Mirrored to localStorage so a hard
 *  refresh keeps the user signed in. */
const tokenStore: { value: string | null } = { value: null };

function readStoredToken(): string | null {
  if (typeof window === "undefined") return null;
  try {
    return window.localStorage.getItem(TOKEN_STORAGE_KEY);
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
    }
  } catch {
    // localStorage may be unavailable (private mode); we still hold it in memory.
  }
}

export function getAuthToken(): string | null {
  if (tokenStore.value === null) {
    tokenStore.value = readStoredToken();
  }
  return tokenStore.value;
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

export function getApiClient(locale: string = "fr"): HotelErpClient {
  if (!singleton) {
    singleton = new HotelErpClient(getAuthToken(), locale);
  }
  return singleton;
}

/** Reset the singleton — call after logout to force a fresh client on next use. */
export function resetApiClient(): void {
  singleton = null;
}

export { ApiError };
export type { HotelErpClient } from "@hotel-erp/api-client";
