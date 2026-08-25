/**
 * M34 — Stocks: UI smoke tests.
 *
 * Verifies that every inventory route returns 200 (SSR) and that the
 * primary action buttons render. This is the guard against dead links,
 * missing pages, or unhandled runtime exceptions in the front-end
 * component tree.
 */

import { expect, test } from "../fixtures/auth.fixture";
import { navLink } from "../helpers/portal-helpers";

const ROUTES = [
  { path: "/inventory", expectText: /stocks/i },
  { path: "/inventory/warehouses", expectText: /entrep[oô]ts/i },
  { path: "/inventory/items", expectText: /articles|catalogue/i },
  { path: "/inventory/items/new", expectText: /nouvel article/i },
  { path: "/inventory/movements", expectText: /mouvements/i },
  { path: "/inventory/transfers", expectText: /transferts/i },
  { path: "/inventory/transfers/new", expectText: /transfert/i },
  { path: "/inventory/inventory-counts", expectText: /inventaires/i },
  { path: "/inventory/inventory-counts/new", expectText: /démarrer|inventaire/i },
  { path: "/inventory/categories", expectText: /cat[é]gories/i },
];

test.describe("M34 — Inventory UI smoke", () => {
  test.use({ storageState: undefined });

  test("all inventory routes render without runtime errors", async ({
    groupAndEstablishmentOwner: page,
  }) => {
    for (const { path, expectText } of ROUTES) {
      const response = await page.goto(path);
      expect(response?.status(), `route ${ path } should return 200`).toBeLessThan(400);
      // The route-specific heading or card-title must be present.
      await expect(page.getByText(expectText).first(), `route ${ path } should render its title`).toBeVisible({
        timeout: 8_000,
      });
    }
  });

  test("stock item list lets me open an existing item's detail", async ({
    groupAndEstablishmentOwner: page,
  }) => {
    await page.goto("/inventory/items");
    await page.waitForLoadState("networkidle");
    // Click the first DATA row of the table (row 0 is the header).
    const firstDataRow = page.locator("tbody tr").first();
    await firstDataRow.waitFor({ state: "visible", timeout: 8_000 });
    await firstDataRow.click();
    await page.waitForURL(/\/inventory\/items\/[^/]+$/, { timeout: 10_000 });
    await expect(page.getByRole("link", { name: /modifier/i }).first()).toBeVisible({
      timeout: 8_000,
    });
    await expect(page.getByRole("button", { name: /archiver/i })).toBeVisible({
      timeout: 8_000,
    });
  });

  test("start inventory wizard renders the warehouse selector", async ({
    groupAndEstablishmentOwner: page,
  }) => {
    await page.goto("/inventory/inventory-counts/new");
    await expect(page.getByText(/entrep[oô]t cible/i)).toBeVisible();
  });

  test("warehouse detail page lists items present in the warehouse", async ({
    groupAndEstablishmentOwner: page,
  }) => {
    await page.goto("/inventory/warehouses");
    await page.waitForLoadState("networkidle");
    // Click the title area of the first card (avoid the trailing
    // delete button which uses stopPropagation).
    const firstTitle = page
      .locator("main [class*='cursor-pointer'] h3, main [class*='cursor-pointer'] h2")
      .first();
    await firstTitle.click();
    await expect(page).toHaveURL(/\/inventory\/warehouses\/[0-9a-f-]+$/, {
      timeout: 10_000,
    });
    await expect(
      page.getByRole("button", { name: /Enregistrer un mouvement/i }),
    ).toBeVisible({ timeout: 8_000 });
    await expect(page.getByRole("button", { name: /Nouvel article/i })).toBeVisible();
    await expect(page.getByRole("button", { name: /Transférer/i })).toBeVisible();
    // The KPI cards render the warehouse's stock metrics.
    await expect(page.getByText(/Articles en stock/i)).toBeVisible();
    await expect(page.getByText(/Valeur du stock/i)).toBeVisible();
  });
});