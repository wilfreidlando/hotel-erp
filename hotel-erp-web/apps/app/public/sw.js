/* ============================================================================
 * Hotel ERP — Service Worker
 * ----------------------------------------------------------------------------
 * Layer 1 of the offline-first strategy:
 *   - The Service Worker serves a cached shell so the app boots when the
 *     device is offline.
 *   - Mutations (POST/PUT/PATCH/DELETE) are NOT handled here. They are
 *     queued in IndexedDB by the client and drained by PowerSync on
 *     reconnect. Returning a synthetic 503 from the SW would silently
 *     break the optimistic UI.
 *   - The Workbox runtime is loaded from the official Google CDN at
 *     runtime via `importScripts`. We don't compile / bundle /sw.js in
 *     the Next.js build (no Workbox plugin in this repo) — keeping the
 *     build graph small and the SW easy to audit.
 *
 * Caching strategy summary:
 *   ┌──────────────────────────┬────────────────────┬──────────────────────┐
 *   │ Match                    │ Strategy           │ Cache name / notes   │
 *   ├──────────────────────────┼────────────────────┼──────────────────────┤
 *   │ Navigations (HTML pages) │ NetworkFirst       │ `pages` (3s timeout) │
 *   │                          │   + /offline       │ fallback to /offline │
 *   ├──────────────────────────┼────────────────────┼──────────────────────┤
 *   │ /_next/static/*          │ CacheFirst         │ `static-resources`   │
 *   │ /logo.svg, fonts, images │                    │ content-hashed       │
 *   ├──────────────────────────┼────────────────────┼──────────────────────┤
 *   │ GET /api/v1/*            │ NetworkFirst       │ `api-get` (5s)       │
 *   ├──────────────────────────┼────────────────────┼──────────────────────┤
 *   │ POST/PUT/PATCH/DELETE    │ NetworkOnly        │ never cached, never  │
 *   │   /api/v1/*              │ (pass through)     │ intercepted for sync │
 *   └──────────────────────────┴────────────────────┴──────────────────────┘
 * ========================================================================== */

/* eslint-disable no-restricted-globals, no-undef */

importScripts(
  "https://storage.googleapis.com/workbox-cdn/releases/7.3.0/workbox-sw.js",
);

if (self.workbox) {
  // Turn on Workbox's verbose logging only in dev to keep prod logs quiet.
  // The SW does not have process.env at runtime, so we sniff the host.
  try {
    const isDev =
      self.location.hostname === "localhost" ||
      self.location.hostname === "127.0.0.1" ||
      self.location.hostname.endsWith(".localhost");
    workbox.setConfig({ debug: isDev });
  } catch {
    /* setConfig is a no-op on older Workbox versions — fail open. */
  }

  // --------------------------------------------------------------------------
  // 1. Precache the static shell.
  //    We do NOT use workbox-build's manifest injection (no build plugin
  //    here), so the URL list is hand-curated. Bump the revision string on
  //    every intentional change so the browser evicts the old cache.
  // --------------------------------------------------------------------------
  workbox.precaching.precacheAndRoute([
    { url: "/", revision: "v1-2026-07-15" },
    { url: "/offline", revision: "v1-2026-07-15" },
    { url: "/manifest.json", revision: "v1-2026-07-15" },
    { url: "/logo.svg", revision: "v1-2026-07-15" },
  ]);

  // --------------------------------------------------------------------------
  // 2. _next/static/* — Next.js's content-hashed bundles. These are
  //    immutable; CacheFirst is the right call. A separate cache keeps
  //    eviction policies (maxEntries, maxAgeSeconds) independent of the
  //    navigations cache.
  // --------------------------------------------------------------------------
  workbox.routing.registerRoute(
    ({ url }) => url.pathname.startsWith("/_next/static/"),
    new workbox.strategies.CacheFirst({
      cacheName: "next-static",
      plugins: [
        new workbox.expiration.ExpirationPlugin({
          maxEntries: 200,
          maxAgeSeconds: 60 * 60 * 24 * 30, // 30 days
          purgeOnQuotaError: true,
        }),
      ],
    }),
  );

  // --------------------------------------------------------------------------
  // 3. Static resources served from /public (logo.svg, future icons,
  //    fonts, raster images). CacheFirst with a generous expiration.
  // --------------------------------------------------------------------------
  workbox.routing.registerRoute(
    ({ request, url }) =>
      request.destination === "image" ||
      request.destination === "font" ||
      request.destination === "style" ||
      request.destination === "script" ||
      // The logo is an SVG served as image/svg+xml; some browsers report
      // destination === '' for SVGs, so also match by path.
      url.pathname === "/logo.svg",
    new workbox.strategies.CacheFirst({
      cacheName: "static-resources",
      plugins: [
        new workbox.expiration.ExpirationPlugin({
          maxEntries: 100,
          maxAgeSeconds: 60 * 60 * 24 * 30,
          purgeOnQuotaError: true,
        }),
      ],
    }),
  );

  // --------------------------------------------------------------------------
  // 4. Navigations — every page render.
  //    NetworkFirst with a 3s timeout; on timeout or network error we
  //    fall back to /offline (a static page precached above). The
  //    NetworkFirst cache is also useful for "back online" snappy loads
  //    when the network is flaky.
  // --------------------------------------------------------------------------
  const navigationStrategy = new workbox.strategies.NetworkFirst({
    cacheName: "pages",
    networkTimeoutSeconds: 3,
    plugins: [
      new workbox.expiration.ExpirationPlugin({
        maxEntries: 50,
        maxAgeSeconds: 60 * 60 * 24 * 7, // 7 days
      }),
    ],
  });

  const navigationHandler = async (params) => {
    try {
      // Use the original request for the network call.
      const response = await navigationStrategy.handle(params);
      // If the network produced a 4xx/5xx HTML response, still return it
      // so the user sees the server's 404/500 page. Only fall through
      // to /offline when we couldn't talk to the network at all.
      return response;
    } catch (err) {
      // Network totally unreachable / timeout — serve the offline shell.
      const offline = await caches.match("/offline");
      if (offline) {
        return offline;
      }
      // Last-resort synthetic 503 so the response is well-formed.
      return new Response(
        "<h1>Offline</h1><p>The app shell is not available.</p>",
        { status: 503, headers: { "Content-Type": "text/html; charset=utf-8" } },
      );
    }
  };

  workbox.routing.registerRoute(
    new workbox.routing.NavigationRoute(navigationHandler, {
      // Allow Next.js's own server endpoints and the API to be handled
      // by the more specific routes below. NavigationRoute matches
      // requests with mode === 'navigate', which Next.js uses for RSC
      // payloads and prefetches too — we let those fall through the
      // network as usual and only intercept real document loads.
      denylist: [/^\/api\//, /\/_next\/data\//, /\?__next=/],
    }),
  );

  // --------------------------------------------------------------------------
  // 5. API GETs — stale-while-network is too aggressive for back-office
  //    data; we want fresh-ish responses but still want the user to be
  //    able to scroll history when offline. NetworkFirst with 5s timeout
  //    and a 24h maxAge gives us both.
  //    The IndexedDB queue + PowerSync are the source of truth for
  //    mutations; the SW only reads cached GETs.
  // --------------------------------------------------------------------------
  workbox.routing.registerRoute(
    ({ url, request }) =>
      request.method === "GET" && url.pathname.startsWith("/api/v1/"),
    new workbox.strategies.NetworkFirst({
      cacheName: "api-get",
      networkTimeoutSeconds: 5,
      plugins: [
        new workbox.expiration.ExpirationPlugin({
          maxEntries: 200,
          maxAgeSeconds: 60 * 60 * 24, // 24h
          purgeOnQuotaError: true,
        }),
      ],
    }),
  );

  // --------------------------------------------------------------------------
  // 6. API mutations — pass through, never cache, never return a stale
  //    response. If the network is down, the client's IndexedDB queue
  //    will hold the request and PowerSync will drain it on reconnect.
  //    Registering an explicit NetworkOnly is mostly a guard so a
  //    future-added caching route can't accidentally intercept writes.
  // --------------------------------------------------------------------------
  workbox.routing.registerRoute(
    ({ url, request }) =>
      url.pathname.startsWith("/api/v1/") &&
      request.method !== "GET",
    new workbox.strategies.NetworkOnly(),
  );
} else {
  // Workbox failed to load from the CDN — log so the page can show a
  // visible "offline support disabled" message if it wants to.
  // eslint-disable-next-line no-console
  console.error(
    "[sw] Workbox failed to load from the CDN. The Service Worker is " +
      "active but no runtime caching is configured; only the precache " +
      "shell is available.",
  );
}

// --------------------------------------------------------------------------
// Lifecycle — activate the new SW immediately. Combined with clientsClaim
// this means a fresh deploy takes effect on the next page load instead
// of forcing the user to close every tab.
// --------------------------------------------------------------------------
self.addEventListener("install", () => {
  // eslint-disable-next-line no-console
  console.log("[sw] install — skipWaiting");
  self.skipWaiting();
});

self.addEventListener("activate", (event) => {
  // eslint-disable-next-line no-console
  console.log("[sw] activate — clients.claim");
  event.waitUntil(self.clients.claim());
});

// --------------------------------------------------------------------------
// Optional: allow the page to ask the SW to skip waiting via
// `postMessage({ type: 'SKIP_WAITING' })` (e.g. on a "Update available"
// toast). Keeps the door open without forcing a UI today.
// --------------------------------------------------------------------------
self.addEventListener("message", (event) => {
  if (event.data && event.data.type === "SKIP_WAITING") {
    self.skipWaiting();
  }
});
