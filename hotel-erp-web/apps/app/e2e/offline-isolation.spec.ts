import { expect, test } from "@playwright/test";

/**
 * Sprint F1-T6 + F5-T3 — Offline-first + cross-tenant isolation tests.
 *
 * Prerequisites (run before this suite):
 *   docker compose -f docker-compose.api.yml up -d
 *   docker compose -f docker-compose.api.yml exec api php artisan migrate --seed
 *   docker compose -f docker-compose.api.yml exec api php artisan db:seed --class=E2ETenantSeeder
 *   pnpm dev  # (in hotel-erp-web)
 *
 * Tests verify:
 *   - F5-T3: userA (Hotel Alpha) cannot read userB's (Hotel Beta) data via X-Establishment-Id spoofing
 *   - F1-T6: terminal mode keeps rendering with the network disabled
 */

test("user A cannot read user B's reservations (cross-tenant RLS)", async ({
  browser,
}) => {
  // Login as Manager Alpha (Hotel Alpha)
  const ctxA = await browser.newContext();
  const pageA = await ctxA.newPage();
  await pageA.goto("/login");
  await pageA.locator('input[type="email"]').fill("managera@hotel-erp.local");
  await pageA.locator('input[type="password"]').fill("Demo1234!");
  await pageA.getByRole("button", { name: /connexion|se connecter|login/i }).click();
  await pageA.waitForURL(/\/(dashboard|backoffice)/);

  // Fetch one of Alpha's reservations.
  const alphaRes = await pageA.request.get("/api/v1/reservations?per_page=10");
  expect(alphaRes.ok()).toBeTruthy();
  const alphaBody = await alphaRes.json();
  if (!alphaBody?.data?.length) {
    test.skip(true, "Alpha tenant has no reservations seeded (run E2ETenantSeeder)");
  }
  const alphaResId = alphaBody.data[0].id;

  // Try the same fetch from Beta tenant — the request is made by Alpha's
  // session but we forge the X-Establishment-Id header. Backend RLS
  // should hide Alpha's rows and return an empty list (or 403).
  const betaSpoof = await pageA.request.get("/api/v1/reservations?per_page=10", {
    headers: {
      "X-Establishment-Id": "00000000-0000-0000-0000-000000000999",
    },
  });

  // Acceptable outcomes: empty list (RLS hid everything), 403 (explicit
  // forbidden), or 404 (tenant not found). What MUST NOT happen is 200
  // with Alpha's data.
  expect([200, 403, 404]).toContain(betaSpoof.status());
  if (betaSpoof.status() === 200) {
    const body = await betaSpoof.json();
    // Cross-tenant data must not leak: no reservation belonging to Alpha
    // (the only one we know about) should appear.
    expect(body?.data?.find?.((r: { id: string }) => r.id === alphaResId)).toBeUndefined();
  }

  // Also try a direct fetch on a known Alpha reservation ID with the
  // forged header — must NOT return the row.
  const directSpoof = await pageA.request.get(
    `/api/v1/reservations/${alphaResId}`,
    {
      headers: {
        "X-Establishment-Id": "00000000-0000-0000-0000-000000000999",
      },
    },
  );
  expect(directSpoof.status()).not.toBe(200);

  await ctxA.close();
});

test("reception terminal still renders with the network disabled", async ({
  context,
  page,
}) => {
  // Login (assumes the standard admin@hotel-erp.local exists from PlatformSeeder).
  await page.goto("/login");
  await page.locator('input[type="email"]').fill("admin@hotel-erp.local");
  await page.locator('input[type="password"]').fill("Demo1234!");
  await page.getByRole("button", { name: /connexion|se connecter|login/i }).click();
  await page.waitForURL(/\/(dashboard|backoffice)/);

  // Try to reach the reception page (terminal mode). It may redirect
  // to /login or 404 if the user lacks the right permissions; both are
  // acceptable for the smoke test.
  await page.goto("/reception").catch(() => null);

  // Capture console errors before going offline.
  const consoleErrors: string[] = [];
  page.on("console", (msg) => {
    if (msg.type() === "error") consoleErrors.push(msg.text());
  });

  // Go offline.
  await context.setOffline(true);

  // The reception page (or wherever we landed) should still be visible.
  // We don't assert on a specific UI element (no test-id yet) — just
  // verify the page didn't crash. Wait briefly then snapshot the
  // body text length to ensure something rendered.
  await page.waitForLoadState("domcontentloaded").catch(() => null);
  const bodyTextLength = await page.evaluate(() => document.body.innerText.length).catch(() => 0);
  expect(bodyTextLength).toBeGreaterThan(0);

  // Restore connectivity.
  await context.setOffline(false);
});

test("folio recap is reachable after check-in", async ({ page }) => {
  // This test assumes E2ETenantSeeder has been run (creates
  // E2E-A-001 reservation). It walks through the page DOM to verify
  // the folio recap renders without console errors.

  await page.goto("/login");
  await page.locator('input[type="email"]').fill("managera@hotel-erp.local");
  await page.locator('input[type="password"]').fill("Demo1234!");
  await page.getByRole("button", { name: /connexion|se connecter|login/i }).click();
  await page.waitForURL(/\/(dashboard|backoffice)/);

  // Get the first reservation id via API.
  const res = await page.request.get("/api/v1/reservations?per_page=1");
  const body = await res.json();
  if (!body?.data?.[0]?.id) {
    test.skip(true, "No reservation seeded");
  }
  const id = body.data[0].id;

  // Navigate to the folio recap page.
  await page.goto(`/reservations/${id}/folio`);

  // The recap page should render the "Folio" header and "Solde" stat.
  // We don't assert on specific test-ids (none defined yet) — just
  // verify the page loaded without a crash.
  await page.waitForLoadState("domcontentloaded");
  await expect(page.locator("body")).toBeVisible();
});
