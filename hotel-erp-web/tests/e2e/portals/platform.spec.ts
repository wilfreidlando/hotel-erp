import { expect, test } from "../fixtures/auth.fixture";
import { sidebar, navLink, signOut } from "../helpers/portal-helpers";

/**
 * F13 — portail Plateforme.
 *
 * Prouve : login → dashboard → navigation → déconnexion pour le
 * super-admin (`admin@hotel-erp.local`).
 *
 * Sélecteurs stables utilisés :
 *   - `aria-label="Navigation plateforme"` sur `<aside>` (cf. `platform-sidebar.tsx:95`)
 *   - `aria-label="Se déconnecter"` sur le bouton (cf. `platform-sidebar.tsx:185`)
 *   - libellé `Vue d'ensemble` du premier item de nav
 *
 * Pas de sélecteur CSS sur les `<div>` de section : on lit le nombre
 * d'items `<li>` visibles pour rester stable face aux renommages de
 * classes Tailwind.
 */

test("Plateforme — login → dashboard → navigation → logout", async ({
  platformAdmin,
}) => {
  await platformAdmin.goto("/platform/dashboard");

  const rail = sidebar(platformAdmin, "Navigation plateforme");
  expect(await rail.isVisible()).toBe(true);

  const items = rail.getByRole("link");
  expect(await items.first().isVisible()).toBe(true);
  const count = await items.count();
  expect(count).toBeGreaterThanOrEqual(8);

  await navLink(platformAdmin, /groupes h[ôo]teliers/i).click();
  expect(platformAdmin.url()).toMatch(/\/platform\/groups/);

  await navLink(platformAdmin, /^plans d'abonnements?$/i).click();
  expect(platformAdmin.url()).toMatch(/\/platform\/plans/);

  await navLink(platformAdmin, /vue d'ensemble/i).click();
  expect(platformAdmin.url()).toMatch(/\/platform\/dashboard/);

  await signOut(platformAdmin);
  expect(platformAdmin.url()).toMatch(/\/login/);
});