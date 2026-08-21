import { test as base, type Page, type BrowserContext } from "@playwright/test";
import { TEST_ACCOUNTS, type TestAccountKey } from "./data.fixture";

/**
 * Fixture partagée : login pour chaque type de compte + Page déjà
 * connectée. Chaque test qui en dépend hérite d'un contexte de
 * navigateur vierge (cookies et localStorage vides) — l'isolation est
 * totale entre tests.
 *
 * Les fixtures *remplacent* la `page` par défaut de Playwright :
 * la page par défaut serait vierge (`about:blank`, pas de cookie,
 * pas de localStorage). À la place, on ouvre un BrowserContext
 * neuf, une page dédiée, on y joue le login, et on expose *cette*
 * page via les fixtures `platformAdmin`, `groupAndEstablishmentOwner`,
 * `receptionist`. Le test déstructure uniquement le nom de fixture
 * dont il a besoin — pas d'autre `page` à attendre.
 *
 * `expect` est ré-exporté pour les usages classiques (`expect(page).toBeVisible()`).
 *
 * Si le test n'a pas besoin d'authentification (test « Sans session »
 * de `isolation.spec.ts`), il ne déstructure aucun de ces fixtures —
 * la `page` par défaut reste disponible, vierge, et c'est ce qu'on
 * veut.
 */

type AccountFixtures = {
  platformAdmin: Page;
  groupAndEstablishmentOwner: Page;
  receptionist: Page;
};

/** Cookie de routage posé par `syncRoutingCookie()` après login (cf. middleware.ts). */
const ROUTING_COOKIE = "mh_ctx";

export const test = base.extend<AccountFixtures>({
  platformAdmin: async ({ browser }, use) => {
    const context = await browser.newContext();
    const page = await context.newPage();
    await login(page, TEST_ACCOUNTS.platformAdmin);
    await use(page);
    await context.close();
  },

  groupAndEstablishmentOwner: async ({ browser }, use) => {
    const context = await browser.newContext();
    const page = await context.newPage();
    await login(page, TEST_ACCOUNTS.groupAndEstablishmentOwner);
    await use(page);
    await context.close();
  },

  receptionist: async ({ browser }, use) => {
    const context = await browser.newContext();
    const page = await context.newPage();
    await login(page, TEST_ACCOUNTS.receptionist);
    await use(page);
    await context.close();
  },
});

export { expect } from "@playwright/test";

/**
 * Helper bas niveau — complète le formulaire de login de l'écran
 * commun (`/(auth)/login`) puis attend que la session locale ET le
 * cookie de routage soient en place avant de rendre la main.
 *
 * Le formulaire déclenche un re-render React dès que `setSession()`
 * est appelé (cf. `session-provider.tsx::persistNew`). Le
 * `useEffect` de `login-page.tsx` voit alors `[hydrated, session]`
 * truthy et appelle `router.replace(...)` — **avant** que
 * `syncRoutingCookie()` n'ait posé le cookie. C'est exactement le
 * bug latent documenté dans l'audit §2.2. Le navigateur part donc
 * vers `/dashboard` sans cookie, le middleware Edge renvoie
 * `/login?next=/dashboard`. La session locale et le cookie finissent
 * par être posés, mais l'utilisateur n'est plus sur la bonne page.
 *
 * Stratégie : on attend les deux (localStorage + cookie). On ne
 * déclenche pas de `waitForURL` ici — la première navigation
 * post-login est perdue à cause du bug. C'est au test de naviguer
 * explicitement vers sa cible ; le cookie est alors posé et le
 * middleware accepte.
 */
async function login(
  page: Page,
  account: (typeof TEST_ACCOUNTS)[TestAccountKey],
): Promise<void> {
  await page.goto("/login");
  await page.locator('input[type="email"]').fill(account.email);
  await page.locator('input[type="password"]').fill(account.password);
  await page
    .getByRole("button", { name: /connexion|se connecter|login/i })
    .click();

  await page.waitForFunction(
    () => window.localStorage.getItem("hotel-erp:session:v1") !== null,
    undefined,
    { timeout: 15_000 },
  );

  await waitForCookie(page.context(), ROUTING_COOKIE, 15_000);
}

async function waitForCookie(
  context: BrowserContext,
  name: string,
  timeoutMs: number,
): Promise<void> {
  const deadline = Date.now() + timeoutMs;
  while (Date.now() < deadline) {
    const cookies = await context.cookies();
    if (cookies.some((c) => c.name === name)) return;
    await new Promise((resolve) => setTimeout(resolve, 100));
  }
  throw new Error(
    `Cookie "${name}" not set after ${timeoutMs}ms (signIn → syncRoutingCookie failed)`,
  );
}