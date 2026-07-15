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
