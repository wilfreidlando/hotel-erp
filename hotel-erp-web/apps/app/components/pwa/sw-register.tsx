"use client";

import { useEffect } from "react";

/**
 * Mounts the Service Worker (`/sw.js`) on the client.
 *
 * Render: returns `null` — this component only runs side effects.
 *
 * Behaviour:
 *   - No-op when `process.env.NODE_ENV !== "production"` so HMR
 *     doesn't fight with the SW in dev (Next.js dev server already
 *     rebuilds / changes files, which would constantly invalidate
 *     the precache and confuse the SW).
 *   - No-op when `navigator.serviceWorker` is missing (very old
 *     browsers, non-secure contexts).
 *   - On production: registers `/sw.js` with scope `/` (the
 *     `Service-Worker-Allowed: /` response header in
 *     `next.config.mjs` is what makes the cross-scope claim legal).
 *   - Watches for an updated SW (`state === "installed"` with an
 *     existing controller) and triggers `skipWaiting()` so the new
 *     version takes effect on the next navigation. Combined with
 *     `clientsClaim` in the SW, this means a deploy is live within
 *     one page load, without forcing the user to close every tab.
 *
 * The component is mounted once from `app/layout.tsx`.
 */
export function SwRegister() {
  useEffect(() => {
    // Bail out in dev — see the doc comment above.
    if (process.env.NODE_ENV !== "production") {
      // eslint-disable-next-line no-console
      console.log("[sw] skipped registration (development mode)");
      return;
    }

    if (typeof navigator === "undefined" || !("serviceWorker" in navigator)) {
      // eslint-disable-next-line no-console
      console.warn("[sw] not supported in this browser");
      return;
    }

    // Register after the initial paint so the SW install doesn't
    // compete with hydration for the main thread.
    const handle = window.setTimeout(() => {
      navigator.serviceWorker
        .register("/sw.js", { scope: "/" })
        .then((registration) => {
          // eslint-disable-next-line no-console
          console.log(
            "[sw] registered with scope:",
            registration.scope,
          );

          // If a new SW is installed while the page is open, prompt
          // it to take over as soon as the user navigates again.
          registration.addEventListener("updatefound", () => {
            const next = registration.installing;
            if (!next) return;
            next.addEventListener("statechange", () => {
              if (
                next.state === "installed" &&
                navigator.serviceWorker.controller
              ) {
                // eslint-disable-next-line no-console
                console.log(
                  "[sw] update installed — telling it to skip waiting",
                );
                // The SW listens for { type: "SKIP_WAITING" } and
                // calls self.skipWaiting().
                next.postMessage({ type: "SKIP_WAITING" });
              }
            });
          });
        })
        .catch((err) => {
          // eslint-disable-next-line no-console
          console.error("[sw] registration failed:", err);
        });
    }, 0);

    return () => window.clearTimeout(handle);
  }, []);

  return null;
}
