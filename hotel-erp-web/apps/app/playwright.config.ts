import { defineConfig, devices } from "@playwright/test";

/**
 * Playwright config — end-to-end tests for the Hotel ERP back-office.
 *
 * The tests run against a fully built stack (postgres + redis + api
 * on :8000 + web on :3000) launched via `up.bat` / `up.sh`. CI should
 * `pnpm --filter app test:e2e` after the stack is healthy.
 *
 * Why we don't start the dev server here:
 *   - The Next.js dev server in the web container is already running
 *     and is the same one the docker-compose stack starts. Spinning
 *     up a second one would double-port-collision and waste memory.
 *   - The API container does its own `php artisan migrate --seed`
 *     on first boot, so by the time `webBaseURL` is reachable the
 *     DB is ready and the seed admin user exists.
 */
const webBaseURL = process.env.PLAYWRIGHT_BASE_URL ?? "http://localhost:3000";
const apiBaseURL = process.env.PLAYWRIGHT_API_URL ?? "http://localhost:8000";

export default defineConfig({
  testDir: "./e2e",
  // Spec files are co-located with the app they exercise.
  // A 30s per-test budget is generous for a back-office in a healthy
  // stack; raise it for CI on slow runners.
  timeout: 30_000,
  expect: { timeout: 5_000 },
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  workers: process.env.CI ? 1 : undefined,
  reporter: process.env.CI ? "github" : "list",
  use: {
    baseURL: webBaseURL,
    trace: "retain-on-failure",
    screenshot: "only-on-failure",
    video: "retain-on-failure",
    // Stay close to the back-office viewport — large enough for
    // sidebar + content, small enough to fail on overflow regressions.
    viewport: { width: 1440, height: 900 },
    locale: "fr-FR",
    timezoneId: "Europe/Paris",
  },
  projects: [
    {
      name: "chromium",
      use: { ...devices["Desktop Chrome"] },
    },
    // We do not currently cover Safari or Firefox in CI — the
    // hospital-client demographic is overwhelmingly Chrome/Edge.
    // Add a firefox / webkit project when product asks for it.
  ],
  // The web server is expected to be up already. We still expose
  // `webServer` as a no-op so `pnpm test:e2e` works in isolation
  // during local dev (the dev server can be passed via npm script).
  webServer: process.env.PLAYWRIGHT_NO_WEBSERVER
    ? undefined
    : {
        command: "echo 'web/api expected to be running externally'",
        url: webBaseURL,
        reuseExistingServer: true,
        timeout: 5_000,
      },
});
