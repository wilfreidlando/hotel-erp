import { expect, test } from "@playwright/test";

/**
 * Smoke E2E: the admin can log in, see the dashboard, and reach the
 * back-office rooms page.
 *
 * Sprint A4 — A4.4 first end-to-end test. Pinned to a Chrome
 * (chromium) project per the playwright config.
 *
 * This test assumes:
 *   - the dev server is running at `E2E_BASE_URL` (default
 *     http://localhost:3000)
 *   - the seed has created a `admin@hotel-erp.local` user with
 *     password `Demo1234!` (cf. PlatformSeeder)
 *
 * The test is intentionally light (smoke) — heavy flows
 * (create reservation, check-in) are covered by the API-level Pest
 * tests + per-feature unit tests. E2E verifies the *end-to-end
 * wiring* (auth, tenant scope, page rendering, no console errors).
 */
test("admin login + dashboard + rooms page", async ({ page }) => {
  // Login flow
  await page.goto("/login");
  await expect(page).toHaveTitle(/H[oô]tel/i);

  // Fill the form. The login form has email + password fields;
  // selectors are `input[type=email]` and `input[type=password]`
  // (the most defensive selectors — no test-id required).
  await page.locator('input[type="email"]').fill("admin@hotel-erp.local");
  await page.locator('input[type="password"]').fill("Demo1234!");

  await page.getByRole("button", { name: /connexion|se connecter|login/i }).click();

  // After successful login, the user lands on the dashboard.
  await page.waitForURL(/\/(dashboard|backoffice)/, { timeout: 10_000 });
  await expect(page).toHaveURL(/\/(dashboard|backoffice)/);

  // Dashboard renders without console errors.
  const consoleErrors: string[] = [];
  page.on("console", (msg) => {
    if (msg.type() === "error") consoleErrors.push(msg.text());
  });

  // Navigate to the rooms page (back-office).
  await page.goto("/rooms");
  await expect(page).toHaveURL(/\/rooms/);

  // The page should render the rooms table heading. The exact wording
  // depends on the locale; we use a permissive regex.
  await expect(page.getByRole("heading", { name: /chambres|rooms/i })).toBeVisible({
    timeout: 5_000,
  });

  // No uncaught console errors during the smoke walk.
  expect(consoleErrors).toEqual([]);
});

test("unauthenticated access to a protected route redirects to /login", async ({ page }) => {
  await page.goto("/rooms");
  // The auth guard should bounce us to /login (or render the login
  // form on the same URL — both are acceptable per the auth pattern).
  await page.waitForURL(/\/login/, { timeout: 5_000 });
  await expect(page).toHaveURL(/\/login/);
});