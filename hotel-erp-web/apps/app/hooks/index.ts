/**
 * Public surface of the hooks package.
 *
 * Conventions:
 *   - Queries (read hooks) live in `./queries` and follow the
 *     `use<Domain><Action>` naming pattern. They wrap TanStack Query.
 *   - Mutations (write hooks) live in `./mutations` and follow the
 *     `use<Domain><Action>` naming pattern. They wrap TanStack Query
 *     mutations; offline writes go through PowerSync — see
 *     `useOfflineInit` and `useOfflineStatus`.
 *
 * Pages should only import from `@/hooks` (this barrel). Importing
 * internal submodules directly is reserved for tests and tooling.
 */
export * from "./queries";
export * from "./mutations";
export { useOfflineInit } from "./use-offline-init";
export { useOfflineStatus, type OfflineStatus } from "./use-offline-status";

/**
 * Repository pattern (Vol.3 §10.2) — re-exported here for ergonomic
 * consumption by pages inside `(backoffice)` and `(terminal)` route
 * groups. The provider lives at `@/lib/repositories/repository-provider`.
 */
export {
  RepositoryProvider,
  useRepositoryBundle,
  useRoomsRepository,
  useEstablishmentsRepository,
  useReservationsRepository,
  useCheckInRepository,
} from "@/lib/repositories/repository-provider";
export type {
  RepositoryBundle,
  RepositoryMode,
} from "@/lib/repositories/repository-provider";
