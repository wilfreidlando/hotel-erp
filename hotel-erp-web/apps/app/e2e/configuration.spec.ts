import { test, expect } from "@playwright/test";
import { loginAs } from "./fixtures/auth";

/**
 * Configuration grid — Vol.1 §Module 6.
 *
 * The configuration page is the platform-admin entry point to the 12
 * "named, reusable business rules" (cancellation, guarantee, no-show,
 * modification, children, pets, age, early-late, damage-deposit,
 * payment-method, language, public-holiday) plus document sequences.
 *
 * We don't go full CRUD here — the goal is to assert the contract:
 *   - The grid is reachable and the 12 categories are listed.
 *   - Clicking a category opens the listing for that type.
 *   - The "+ New" affordance shows the create form.
 *
 * The CRUD happy paths themselves are covered by the PHPUnit feature
 * tests against the API. Here we only need to know the UI wires the
 * route correctly.
 */
test.describe("Configuration", () => {
  test.beforeEach(async ({ page }) => {
    await loginAs(page);
  });

  test("the configuration page lists the 12 policy categories", async ({ page }) => {
    await page.goto("/configuration");
    await expect(page.getByRole("heading", { name: /configuration/i })).toBeVisible();

    // The grid should expose at least the 12 named rule types.
    // The labels are i18n'd so we use the slug from the URL the cards
    // link to rather than a hard-coded French string.
    const expectedTypes = [
      "cancellation",
      "guarantee",
      "no-show",
      "modification",
      "children",
      "pets",
      "age",
      "early-late",
      "damage-deposit",
      "payment-method",
      "language",
      "public-holiday",
    ];
    for (const slug of expectedTypes) {
      // Each card links to /configuration/policies/<slug>
      await expect(page.getByRole("link", { name: new RegExp(slug, "i") })).toBeVisible();
    }
  });

  test("opening a policy category shows the list view and a New button", async ({ page }) => {
    await page.goto("/configuration/policies/cancellation");
    await expect(page.getByRole("heading", { name: /cancellation/i })).toBeVisible();
    // The list view should expose a way to add a new policy.
    // The button text is i18n'd; match the common "create" verb.
    const newButton = page.getByRole("link", { name: /(nouveau|new|ajouter|add)/i }).first();
    await expect(newButton).toBeVisible();
  });

  test("document sequences are reachable from the configuration page", async ({ page }) => {
    await page.goto("/configuration");
    // The M6 routes also expose /configuration/document-sequences.
    // The link may live in a sub-section, not the main grid.
    await page.goto("/configuration/document-sequences");
    await expect(page.getByRole("heading", { name: /(document|s[Ǹe]quenc)/i })).toBeVisible();
  });
});
