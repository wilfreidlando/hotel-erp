import { test, expect } from "@playwright/test";

test("debug 2", async ({ page, context }) => {
  await page.goto("http://localhost:3100/login");
  await page.locator('input[type="email"]').fill("admin@hotel-erp.local");
  await page.locator('input[type="password"]').fill("Demo1234!");
  await page.getByRole("button", { name: /se connecter/i }).click();
  
  // Wait for cookie to be set
  for (let i = 0; i < 30; i++) {
    const cookies = await context.cookies();
    if (cookies.some((c) => c.name === "mh_ctx")) break;
    await page.waitForTimeout(200);
  }
  
  const cookies = await context.cookies();
  console.log("=== COOKIES BEFORE GOTO ===");
  cookies.forEach((c) => console.log(`name=${c.name} domain=${c.domain} path=${c.path} httpOnly=${c.httpOnly} secure=${c.secure} sameSite=${c.sameSite}`));
  
  // Now navigate to platform dashboard
  console.log("=== GOTO /platform/dashboard ===");
  const response = await page.goto("http://localhost:3100/platform/dashboard");
  console.log("Status:", response?.status());
  console.log("URL:", page.url());
});
