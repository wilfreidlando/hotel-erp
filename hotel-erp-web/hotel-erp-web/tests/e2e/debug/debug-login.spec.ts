import { test, expect } from "@playwright/test";

test("debug login", async ({ page }) => {
  const consoleMessages: string[] = [];
  page.on("console", (msg) => consoleMessages.push(`[${msg.type()}] ${msg.text()}`));
  page.on("pageerror", (err) => consoleMessages.push(`[PAGE ERROR] ${err.message}`));

  await page.goto("http://localhost:3100/login");
  await page.locator('input[type="email"]').fill("admin@hotel-erp.local");
  await page.locator('input[type="password"]').fill("Demo1234!");
  
  console.log("=== BEFORE CLICK ===");
  await page.getByRole("button", { name: /se connecter/i }).click();
  
  await page.waitForTimeout(5000);
  
  console.log("=== CONSOLE ===");
  consoleMessages.forEach((m) => console.log(m));
  
  console.log("=== LOCALSTORAGE ===");
  const ls = await page.evaluate(() => {
    const items: Record<string, string> = {};
    for (let i = 0; i < localStorage.length; i++) {
      const k = localStorage.key(i);
      if (k) items[k] = localStorage.getItem(k) ?? "";
    }
    return items;
  });
  console.log(JSON.stringify(ls, null, 2));
  
  console.log("=== URL ===");
  console.log(page.url());
});
