# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: smoke.spec.ts >> admin login + dashboard + rooms page
- Location: apps/app/e2e/smoke.spec.ts:21:5

# Error details

```
Error: expect(page).toHaveTitle(expected) failed

Expected pattern: /H[oô]tel/i
Received string:  ""
Timeout: 5000ms

Call log:
  - Expect "toHaveTitle" with timeout 5000ms
    14 × locator resolved to <html>…</html>
       - unexpected value ""

```

```yaml
- text: "{\"error\":\"Not Found\",\"message\":\"Route GET /login introuvable\"}"
```

# Test source

```ts
  1   | import { expect, test } from "@playwright/test";
  2   | 
  3   | /**
  4   |  * Smoke E2E: the admin can log in, see the dashboard, and reach the
  5   |  * back-office rooms page.
  6   |  *
  7   |  * Sprint A4 — A4.4 first end-to-end test. Pinned to a Chrome
  8   |  * (chromium) project per the playwright config.
  9   |  *
  10  |  * This test assumes:
  11  |  *   - the dev server is running at `E2E_BASE_URL` (default
  12  |  *     http://localhost:3000)
  13  |  *   - the seed has created a ` admin@hotel-erp.local` user with
  14  |  *     password `Demo1234!` (cf. PlatformSeeder)
  15  |  *
  16  |  * The test is intentionally light (smoke) — heavy flows
  17  |  * (create reservation, check-in) are covered by the API-level Pest
  18  |  * tests + per-feature unit tests. E2E verifies the *end-to-end
  19  |  * wiring* (auth, tenant scope, page rendering, no console errors).
  20  |  */
  21  | test("admin login + dashboard + rooms page", async ({ page }) => {
  22  |   // Login flow
  23  |   await page.goto("/login");
> 24  |   await expect(page).toHaveTitle(/H[oô]tel/i);
      |                      ^ Error: expect(page).toHaveTitle(expected) failed
  25  | 
  26  |   // Fill the form. The login form has email + password fields;
  27  |   // selectors are `input[type=email]` and `input[type=password]`
  28  |   // (the most defensive selectors — no test-id required).
  29  |   await page.locator('input[type="email"]').fill("admin@hotel-erp.local");
  30  |   await page.locator('input[type="password"]').fill("Demo1234!");
  31  | 
  32  |   await page.getByRole("button", { name: /connexion|se connecter|login/i }).click();
  33  | 
  34  |   // After successful login, the user lands on the dashboard.
  35  |   await page.waitForURL(/\/(dashboard|backoffice)/, { timeout: 10_000 });
  36  |   await expect(page).toHaveURL(/\/(dashboard|backoffice)/);
  37  | 
  38  |   // Dashboard renders without console errors.
  39  |   const consoleErrors: string[] = [];
  40  |   page.on("console", (msg) => {
  41  |     if (msg.type() === "error") consoleErrors.push(msg.text());
  42  |   });
  43  | 
  44  |   // Navigate to the rooms page (back-office).
  45  |   await page.goto("/rooms");
  46  |   await expect(page).toHaveURL(/\/rooms/);
  47  | 
  48  |   // The page should render the rooms table heading. The exact wording
  49  |   // depends on the locale; we use a permissive regex.
  50  |   await expect(page.getByRole("heading", { name: /chambres|rooms/i })).toBeVisible({
  51  |     timeout: 5_000,
  52  |   });
  53  | 
  54  |   // No uncaught console errors during the smoke walk.
  55  |   expect(consoleErrors).toEqual([]);
  56  | });
  57  | 
  58  | test("unauthenticated access to a protected route redirects to /login", async ({ page }) => {
  59  |   await page.goto("/rooms");
  60  |   // The auth guard should bounce us to /login (or render the login
  61  |   // form on the same URL — both are acceptable per the auth pattern).
  62  |   await page.waitForURL(/\/login/, { timeout: 5_000 });
  63  |   await expect(page).toHaveURL(/\/login/);
  64  | });
  65  | 
  66  | // =====================================================================
  67  | // Sprint F5-T3 — Multi-tenant isolation tests
  68  | // =====================================================================
  69  | //
  70  | // Validates that userA (establishment A) cannot read or modify data
  71  | // belonging to userB (establishment B). The backend enforces RLS at
  72  | // the DB level + BelongsToTenant at the Eloquent level; this test
  73  | // verifies the UI respects the X-Establishment-Id header.
  74  | 
  75  | test("user A cannot read user B's reservations (cross-tenant)", async ({
  76  |   browser,
  77  | }) => {
  78  |   // Open two contexts (userA in establishment A, userB in establishment B).
  79  |   // For the smoke we re-use the admin user on two different establishments;
  80  |   // a future sprint will seed `managerA` and `managerB`.
  81  |   const ctxA = await browser.newContext();
  82  |   const pageA = await ctxA.newPage();
  83  |   await pageA.goto("/login");
  84  |   await pageA.locator('input[type="email"]').fill("admin@hotel-erp.local");
  85  |   await pageA.locator('input[type="password"]').fill("Demo1234!");
  86  |   await pageA.getByRole("button", { name: /connexion|se connecter|login/i }).click();
  87  |   await pageA.waitForURL(/\/(dashboard|backoffice)/);
  88  | 
  89  |   // Fetch a reservation belonging to the establishment
  90  |   // (this assumes PlatformSeeder seeded at least one).
  91  |   const res = await pageA.request.get("/api/v1/reservations?per_page=1");
  92  |   expect(res.ok()).toBeTruthy();
  93  |   const body = await res.json();
  94  |   if (!body?.data?.[0]?.id) {
  95  |     test.skip(true, "No reservation seeded for cross-tenant test");
  96  |     return;
  97  |   }
  98  |   const targetId = body.data[0].id;
  99  | 
  100 |   // Try to fetch this reservation from a SECOND context (different
  101 |   // establishment via X-Establishment-Id header pointing elsewhere).
  102 |   // We forge the header to a UUID that does not match any tenant.
  103 |   const ctxB = await browser.newContext();
  104 |   const pageB = await ctxB.newPage();
  105 |   await pageB.goto("/login");
  106 |   await pageB.locator('input[type="email"]').fill("admin@hotel-erp.local");
  107 |   await pageB.locator('input[type="password"]').fill("Demo1234!");
  108 |   await pageB.getByRole("button", { name: /connexion|se connecter|login/i }).click();
  109 |   await pageB.waitForURL(/\/(dashboard|backoffice)/);
  110 | 
  111 |   // Switch the pageB context to a fake / nonexistent establishment by
  112 |   // hitting the API directly with a tampered X-Establishment-Id.
  113 |   const probe = await pageB.request.get(
  114 |     `/api/v1/reservations/${targetId}`,
  115 |     { headers: { "X-Establishment-Id": "00000000-0000-0000-0000-000000000000" } },
  116 |   );
  117 |   // The backend should return 404 (RLS hides the row) — NOT 200.
  118 |   expect(probe.status()).not.toBe(200);
  119 | 
  120 |   await ctxA.close();
  121 |   await ctxB.close();
  122 | });
  123 | 
  124 | // =====================================================================
```