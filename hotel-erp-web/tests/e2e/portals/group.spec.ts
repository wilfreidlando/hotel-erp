import { expect, test } from "../fixtures/auth.fixture";
import { sidebar, navLink, signOut } from "../helpers/portal-helpers";

/**
 * F13 — portail Groupe.
 *
 * Le compte de démo `owner@hotel-erp.local` a *à la fois* un rôle
 * groupe et un rôle établissement (`resolvePostLoginPath` le dépose
 * donc sur `/dashboard`, pas sur `/group/dashboard`). Le portail
 * groupe reste accessible manuellement tant que le claim `gid` est
 * présent dans le cookie de routage — ce que le seeder pose bien
 * (`user_groups` + `user_roles` au périmètre groupe).
 *
 * Le test ouvre donc `/group/dashboard` après login et vérifie la
 * présence de la sidebar groupe. C'est le comportement attendu pour
 * un directeur multi-sites (lit le groupe, opère ses hôtels) — la
 * nav entre portails est normale, pas une escalade de privilèges.
 *
 * Si un compte *groupe-pur* (sans établissement) est ajouté au
 * seeder, ce test gagnera à être complété par un `test.skip` ici.
 */

test("Groupe — login → accès manuel au portail → navigation → logout", async ({
  groupAndEstablishmentOwner,
}) => {
  await groupAndEstablishmentOwner.goto("/group/dashboard");

  const rail = sidebar(groupAndEstablishmentOwner, "Navigation groupe");
  await expect(rail).toBeVisible();

  const items = rail.getByRole("link");
  await expect(items.first()).toBeVisible();
  // Vague A.2 — 5 onglets livrés (cf. `group-sidebar.tsx:36-46`)
  await expect(items).toHaveCount(5);

  await navLink(groupAndEstablishmentOwner, /^tableau de bord$/i).click();
  await expect(groupAndEstablishmentOwner).toHaveURL(/\/group\/dashboard$/);

  await navLink(groupAndEstablishmentOwner, /^établissements$/i).click();
  await expect(groupAndEstablishmentOwner).toHaveURL(/\/group\/establishments/);

  await navLink(groupAndEstablishmentOwner, /^collaborateurs$/i).click();
  await expect(groupAndEstablishmentOwner).toHaveURL(/\/group\/members/);

  await navLink(groupAndEstablishmentOwner, /^souscription$/i).click();
  await expect(groupAndEstablishmentOwner).toHaveURL(/\/group\/subscription/);

  await signOut(groupAndEstablishmentOwner);
  await expect(groupAndEstablishmentOwner).toHaveURL(/\/login/);
});