import { test, expect, type Page } from "@playwright/test";

/**
 * Shared login helper.
 *
 * The default seed user is `admin@hotel-erp.local` / `admin` (see
 * `database/seeders/DatabaseSeeder.php`). Every spec that needs an
 * authenticated session calls `loginAs(page, ...)` in `beforeEach`.
 */
const DEFAULT_EMAIL = process.env.E2E_USER_EMAIL ?? "admin@hotel-erp.local";
const DEFAULT_PASSWORD = process.env.E2E_USER_PASSWORD ?? "admin";

export async function loginAs(
  page: Page,
  email: string = DEFAULT_EMAIL,
  password: string = DEFAULT_PASSWORD,
): Promise<void> {
  await page.goto("/login");
  await expect(page.getByRole("heading", { name: /connexion|sign in/i })).toBeVisible();
  await page.getByLabel(/e-?mail/i).fill(email);
  await page.getByLabel(/mot de passe|password/i).fill(password);
  await page.getByRole("button", { name: /se connecter|sign in/i }).click();

  // The login form either:
  //   - returns 200 with a session → router.replace("/dashboard"), or
  //   - returns 202 with mfa_required → MFA step appears.
  // We branch on the URL: if we land on /login/mfa or a mfa input
  // shows up, the test environment's seed user should NOT have MFA
  // enabled (it's the platform admin default), so this resolves
  // immediately.
  await page.waitForURL((url) => !url.pathname.startsWith("/login"), { timeout: 10_000 });
}

export async function logout(page: Page): Promise<void> {
  // The header logout button is icon-only — match by aria-label.
  const logoutButton = page.getByRole("button", { name: /d[ée]connexion|log ?out/i });
  await logoutButton.first().click();
  await page.waitForURL(/\/login/);
}

/**
 * Reusable API helpers — wrap the fetch-based API client with Playwright's
 * `request` so specs can seed or assert without going through the UI.
 */
export function getApiContext(page: Page) {
  return page.context().request;
}
