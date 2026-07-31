import { defineConfig, devices } from "@playwright/test";

/**
 * Playwright config for the Hotel ERP web app.
 *
 * Sprint A4 — A4.4 first end-to-end test.
 *
 * Two test projects:
 *   - chromium (default): standard CI run
 *   - webkit:           smoke test Safari rendering
 *
 * Tests live in `e2e/*.spec.ts`. Each test gets a fresh page +
 * storage state (no shared cookies / localStorage).
 *
 * Local dev assumption: the web app is reachable at
 * http://localhost:3000. In CI, the workflow starts the dev server
 * before invoking playwright (`web-ci.yml`).
 */
export default defineConfig({
  testDir: "./e2e",
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  workers: process.env.CI ? 1 : undefined,
  reporter: process.env.CI ? [["github"], ["html", { open: "never" }]] : "list",
  use: {
    baseURL: process.env.E2E_BASE_URL ?? "http://localhost:3000",
    trace: "on-first-retry",
    screenshot: "only-on-failure",
    video: "retain-on-failure",
    // Locale matches the default UI language.
    locale: "fr-FR",
    timezoneId: "Europe/Paris",
  },
  projects: [
    {
      name: "chromium",
      use: { ...devices["Desktop Chrome"] },
    },
    {
      name: "webkit",
      use: { ...devices["Desktop Safari"] },
    },
  ],
});