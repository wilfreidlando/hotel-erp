/**
 * Public surface of the offline UI components.
 *
 * UI consumers in `app/(terminal)/` import everything from a single
 * path:
 *
 *   import { OfflineStatusBar, useOfflineStatus, CheckinForm } from "@/components/offline";
 *
 * The hooks (useOfflineInit / useOfflineStatus / useOfflineCache /
 * useOfflineMutation / processQueue) are re-exported from the
 * canonical location at `@/hooks/use-offline-...` (task #3). The
 * UI never reaches into `lib/offline/*` directly — only via these
 * hooks.
 */
export { OfflineStatusBar } from "./offline-status-bar";
export {
  CheckinForm,
  type CheckinFormProps,
  type CheckinFormRoomOption,
} from "./checkin-form";

// Canonical offline hooks (task #3). The UI never imports these
// from `@/hooks/...` directly so it stays decoupled from the
// hook-layer internal layout.
export { useOfflineInit } from "@/hooks/use-offline-init";
export { useOfflineStatus } from "@/hooks/use-offline-status";
export {
  useOfflineCache,
  type UseOfflineCacheOptions,
  type UseOfflineCacheResult,
} from "@/hooks/use-offline-cache";
export {
  useOfflineMutation,
  type OfflineHttpMethod as OfflineMutationMethod,
  type UseOfflineMutationOptions as OfflineMutationOptions,
  type UseOfflineMutationResult as OfflineMutationResult,
  type OptimisticCache,
} from "@/hooks/use-offline-mutation";

// Imperative queue drainer (used by the "Force sync" button). The
// canonical implementation lives in `@/lib/offline/sync` and is
// re-exported here so the UI does not have to know about the
// storage layer.
export { processQueue } from "@/lib/offline/sync";
