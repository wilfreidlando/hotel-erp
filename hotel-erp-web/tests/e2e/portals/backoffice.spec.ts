import { expect, test } from "../fixtures/auth.fixture";
import { sidebar, navLink, signOut } from "../helpers/portal-helpers";

/**
 * F13 — portail Établissement (back-office).
 *
 * Compte utilisé : `owner@hotel-erp.local` — a un rattachement actif
 * à l'établissement Sunrise Étoile + le rôle `administrator`. C'est
 * le compte de référence pour le back-office.
 *
 * La sidebar `Navigation principale` (cf. `sidebar.tsx:146`) compte
 * 10 sections (Pilotage, Hébergement, Restauration, Stocks & Achats,
 * Caisse, Établissement, Configuration, Personnel, Aide, Compte).
 * On lit le nombre d'items <a> plutôt que les sections : c'est
 * l'invariant qui compte pour l'utilisateur.
 */

test("Établissement — login → dashboard → navigation → logout", async ({
  groupAndEstablishmentOwner,
}) => {
  await groupAndEstablishmentOwner.goto("/dashboard");

  const rail = sidebar(groupAndEstablishmentOwner, "Navigation principale");
  await expect(rail).toBeVisible();

  const items = rail.getByRole("link");
  await expect(items.first()).toBeVisible();
  // Lecture du nombre total d'items dans la sidebar (≥ 25 aujourd'hui,
  // peut évoluer). On évite une assertion figée pour ne pas casser ce
  // test à chaque ajout d'écran.
  const count = await items.count();
  expect(count).toBeGreaterThanOrEqual(20);

  await navLink(groupAndEstablishmentOwner, /^chambres$/i).click();
  await expect(groupAndEstablishmentOwner).toHaveURL(/\/rooms$/);

  await navLink(groupAndEstablishmentOwner, /^r[ée]servations$/i).click();
  await expect(groupAndEstablishmentOwner).toHaveURL(/\/reservations/);

  await navLink(groupAndEstablishmentOwner, /^stocks$/i).click();
  await expect(groupAndEstablishmentOwner).toHaveURL(/\/inventory/);

  await navLink(groupAndEstablishmentOwner, /^tableau de bord$/i).click();
  await expect(groupAndEstablishmentOwner).toHaveURL(/\/dashboard$/);

  await signOut(groupAndEstablishmentOwner);
  await expect(groupAndEstablishmentOwner).toHaveURL(/\/login/);
});