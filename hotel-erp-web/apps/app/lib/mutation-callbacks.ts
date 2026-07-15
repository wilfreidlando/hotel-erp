/**
 * Shared typing for mutation hook callbacks.
 *
 * Every `use<Domain><Action>()` factory accepts an optional
 * `{ onSuccess, onError }` pair so the calling component can react to
 * the write completing or failing — without having to wrap the hook
 * itself. The internal `onSuccess`/`onError` callbacks (cache
 * invalidations, toasts) always run; the user-provided callbacks run
 * after.
 *
 *   const { mutate } = useCreateReservation({
 *     onSuccess: (res) => router.push(`/reservations/${res.id}`),
 *     onError:   (err) => trackError(err),
 *   });
 *   mutate(input);
 */

import type { ApiError } from "./api-client";

export interface MutationCallbacks<TData> {
  onSuccess?: (data: TData) => void;
  onError?: (error: ApiError) => void;
}