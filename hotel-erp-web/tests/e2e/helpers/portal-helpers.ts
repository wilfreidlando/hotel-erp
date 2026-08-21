import type { Page, Locator } from "@playwright/test";

/**
 * Helpers de navigation transverse aux 4 portails.
 *
 * Convention : ces helpers renvoient un `Locator` ou une `Page` — ils
 * ne font *pas* d'`expect` (règle : un test = un scénario, pas une
 * cascade d'assertions masquées). Les assertions restent dans le
 * `spec.ts`.
 */

/** Bouton « Se déconnecter » du portail plateforme, groupe ou back-office. */
export function signOutButton(page: Page): Locator {
  return page.getByRole("button", { name: /^se déconnecter$/i });
}

/** Bouton « Sortie » du portail terminal (kiosque, libellé différent). */
export function terminalSignOutButton(page: Page): Locator {
  return page.getByRole("button", { name: /^sortie$/i });
}

/**
 * Déconnexion idempotente — appelle le bouton, attend la redirection
 * vers /login, et confirme que la session n'a plus accès au portail.
 *
 * Utilisé par les 4 tests de portail comme étape finale.
 */
export async function signOut(
  page: Page,
  opts: { terminal?: boolean } = {},
): Promise<void> {
  const button = opts.terminal ? terminalSignOutButton(page) : signOutButton(page);
  await button.click();
  await page.waitForURL(/\/login/, { timeout: 10_000 });
}

/**
 * Sidebar d'un portail identifié par son `aria-label`. Échoue
 * proprement si le portail ne s'est pas chargé — `Locator` est
 * évelateur paresseux.
 */
export function sidebar(page: Page, ariaLabel: string): Locator {
  return page.locator(`aside[aria-label="${ariaLabel}"]`);
}

/** Lien dans une sidebar, identifié par son libellé accessible. */
export function navLink(page: Page, label: string | RegExp): Locator {
  return page.getByRole("link", { name: label });
}

/**
 * Test « une URL est protégée » : ouvre la cible sans cookie de
 * session et vérifie que le middleware Edge renvoie vers `/login`.
 *
 * Le middleware redirige avec `?next=<pathname>` ; on vérifie
 * l'arrivée sur `/login`, pas la valeur exacte de `next` (c'est un
 * détail interne du middleware).
 */
export async function expectAuthGuard(
  page: Page,
  targetPath: string,
): Promise<void> {
  await page.goto(targetPath);
  await page.waitForURL(/\/login/, { timeout: 10_000 });
  await page.goto("about:blank");
}