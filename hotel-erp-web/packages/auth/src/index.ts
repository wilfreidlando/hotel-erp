export {
  isExpired,
  shouldRefresh,
  buildSession,
  DEFAULT_SESSION_TTL_MS,
  SESSION_REFRESH_MARGIN_MS,
  hasPermission,
  hasEstablishmentRole,
  hasNoActiveEstablishment,
  type Session,
  type SessionScope,
} from "./session";

export {
  hydrateSession,
  persistSession,
  clearPersistedSession,
  updateActiveEstablishment,
  useSession,
} from "./session-store";

export { createApiClient, type ApiClientFactoryOptions } from "./api-client-factory";

export type { LoginResponse } from "@hotel-erp/domain-types";
