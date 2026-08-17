import { chromium } from "playwright";

(async () => {
  const browser = await chromium.launch({ headless: true });

  {
    const context = await browser.newContext();
    const page = await context.newPage();
    await page.goto("http://localhost:3001/login", { waitUntil: "networkidle" });
    await page.fill('input[type="email"]', "ui-test-groupadmin@example.com");
    await page.fill('input[type="password"]', "TestPass123!");
    await page.click('button[type="submit"]');
    await page.waitForLoadState("networkidle");
    await page.waitForTimeout(1000);

    await page.goto("http://localhost:3001/group/members", { waitUntil: "networkidle" });
    await page.waitForTimeout(1500);
    await page.screenshot({ path: "/tmp/claude-1000/-home-afrikpay-Music-projet-Perso-hotel-erp/91991cdf-7779-4dca-b459-5f59e5911866/scratchpad/fb-group-members.png", fullPage: true });

    await page.goto("http://localhost:3001/group/brands", { waitUntil: "networkidle" });
    await page.waitForTimeout(1500);
    await page.screenshot({ path: "/tmp/claude-1000/-home-afrikpay-Music-projet-Perso-hotel-erp/91991cdf-7779-4dca-b459-5f59e5911866/scratchpad/fb-group-brands.png", fullPage: true });

    await context.close();
  }

  {
    const context = await browser.newContext();
    const page = await context.newPage();
    await page.goto("http://localhost:3001/login", { waitUntil: "networkidle" });
    await page.fill('input[type="email"]', "ui-test-superadmin@example.com");
    await page.fill('input[type="password"]', "TestPass123!");
    await page.click('button[type="submit"]');
    await page.waitForLoadState("networkidle");
    await page.waitForTimeout(1000);

    await page.goto("http://localhost:3001/platform/establishments/pending-validation", { waitUntil: "networkidle" });
    await page.waitForTimeout(1500);
    await page.screenshot({ path: "/tmp/claude-1000/-home-afrikpay-Music-projet-Perso-hotel-erp/91991cdf-7779-4dca-b459-5f59e5911866/scratchpad/fb-platform-queue-datatable.png", fullPage: true });

    await page.goto("http://localhost:3001/platform/tenants", { waitUntil: "networkidle" });
    await page.waitForTimeout(1500);
    await page.screenshot({ path: "/tmp/claude-1000/-home-afrikpay-Music-projet-Perso-hotel-erp/91991cdf-7779-4dca-b459-5f59e5911866/scratchpad/fb-platform-tenants.png", fullPage: true });

    await context.close();
  }

  await browser.close();
  console.log("done");
})().catch((e) => { console.error(e); process.exit(1); });
