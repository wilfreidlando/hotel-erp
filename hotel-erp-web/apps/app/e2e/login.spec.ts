import { test, expect } from "@playwright/test";
import { loginAs, logout } from "./fixtures/auth";

/**
 * Login flow — happy path + the two most common error paths.
 *
 * The login page renders a 2-column hero on `lg+` and stacks on
 * mobile. These tests use the default desktop viewport (1440x900)
 * so the hero is visible. Mobile layout is covered by the
 * responsive-checks Playwright project (not in this initial suite).
 */
test.describe("Login flow", () => {
  test("unauthenticated user is redirected to /login from a protected route", async ({ page }) => {
    await page.goto("/dashboard");
    // Either we land on /login (server redirect) or we see the login
    // form rendered inline. Both are acceptable as long as the
    // unauthenticated state never leaks a 200 from a protected route.
    await expect(page).toHaveURL(/\/login/);
    await expect(page.getByLabel(/e-?mail/i)).toBeVisible();
  });

  test("happy path: admin credentials land on the dashboard", async ({ page }) => {
    await loginAs(page);
    await expect(page).toHaveURL(/\/dashboard/);
    // The dashboard shows the sidebar with the brand mark + at
    // least one nav item. The exact welcome copy is i18n-dependent.
    await expect(page.getByRole("navigation", { name: /navigation principale|main nav/i })).toBeVisible();
  });

  test("wrong password keeps the user on /login and shows an error", async ({ page }) => {
    await page.goto("/login");
    await page.getByLabel(/e-?mail/i).fill("admin@hotel-erp.local");
    await page.getByLabel(/mot de passe|password/i).fill("this-is-not-the-password");
    await page.getByRole("button", { name: /se connecter|sign in/i }).click();

    // The LoginAction throws a generic auth.failed validation error.
    // The exact wording is i18n-bound; the contract is: stay on /login
    // and show an error banner with role="alert".
    await expect(page).toHaveURL(/\/login/);
    await expect(page.getByRole("alert")).toBeVisible();
  });

  test("unknown email is treated identically to wrong password (no enumeration)", async ({ page }) => {
    await page.goto("/login");
    await page.getByLabel(/e-?mail/i).fill("ghost@hotel-erp.local");
    await page.getByLabel(/mot de passe|password/i).fill("whatever");
    await page.getByRole("button", { name: /se connecter|sign in/i }).click();

    await expect(page).toHaveURL(/\/login/);
    await expect(page.getByRole("alert")).toBeVisible();
  });

  test("logout returns to /login and protected routes refuse the now-stale session", async ({ page }) => {
    await loginAs(page);
    await expect(page).toHaveURL(/\/dashboard/);
    await logout(page);
    await expect(page).toHaveURL(/\/login/);

    // Re-navigate to the dashboard — must NOT see protected content.
    await page.goto("/dashboard");
    await expect(page).toHaveURL(/\/login/);
  });
});
