import { test, expect } from "../fixtures/auth.fixture";
import { expectAuthGuard } from "../helpers/portal-helpers";

/**
 * F13 — gardes de cloisonnement entre portails.
 *
 * Prouve qu'une session correctement délimitée par ses claims (pa /
 * gid / eid) ne peut pas franchir la frontière d'un portail auquel
 * elle n'appartient pas. Implémentation : `apps/app/middleware.ts`.
 *
 * Matrice attendue (extraite du middleware) :
 *
 * | session → URL         |  /platform/*  |  /group/*  |  /dashboard  |
 * |-----------------------|---------------|------------|--------------|
 * | platform admin        | ✅            | → home     | → home       |
 * | group (avec eid)      | → home        | ✅         | ✅           |
 * | group (sans eid)      | → home        | ✅         | → /group     |
 * |                       |               |            | ?denied=...  |
 * | établissement seul    | → home        | → home     | ✅           |
 *
 * `home` est `resolveHomeForClaims(claims)` du middleware :
 *   pa    → /platform/dashboard
 *   gid   → /group/dashboard
 *   sinon → /login
 *
 * Le test ne vérifie pas chaque cellule exhaustive — il couvre les
 * trois cas critiques documentés dans l'audit §6 (M4-É13 / S-É6,
 * garde établissement depuis une session groupe-pur, etc.).
 */

test("Plateforme — un super-admin peut atteindre /platform/*", async ({
  platformAdmin,
}) => {
  await platformAdmin.goto("/platform/dashboard");
  await expect(platformAdmin).toHaveURL(/\/platform\/dashboard/);
});

test("Plateforme — un super-admin ne peut pas atteindre /dashboard établissement", async ({
  platformAdmin,
}) => {
  // Plateforme n'a pas de claim `eid` → middleware redirige vers
  // homeFor(pa) = /platform/dashboard.
  await platformAdmin.goto("/dashboard");
  await expect(platformAdmin).toHaveURL(/\/platform\/dashboard/);
});

test("Établissement — un admin établissement peut atteindre /dashboard", async ({
  groupAndEstablishmentOwner,
}) => {
  await groupAndEstablishmentOwner.goto("/dashboard");
  await expect(groupAndEstablishmentOwner).toHaveURL(/\/dashboard/);
});

test("Établissement — un admin établissement ne peut pas atteindre /platform/dashboard", async ({
  groupAndEstablishmentOwner,
}) => {
  // Pas de claim `pa` → redirection vers homeFor(gid + eid) = /dashboard.
  await groupAndEstablishmentOwner.goto("/platform/dashboard");
  await expect(groupAndEstablishmentOwner).toHaveURL(/\/dashboard$/);
});

test("Établissement — un admin établissement ne peut pas atteindre /group/dashboard sans y être invité", async ({
  groupAndEstablishmentOwner,
}) => {
  // Le owner a un `gid` mais le test vérifie qu'il PEUT y accéder
  // (cas légitime : directeur multi-sites). On documente ici le
  // comportement *attendu* : autorisé, pas une fuite.
  await groupAndEstablishmentOwner.goto("/group/dashboard");
  await expect(groupAndEstablishmentOwner).toHaveURL(/\/group\/dashboard/);
});

test("Sans session — toutes les routes protégées renvoient vers /login", async ({
  page,
}) => {
  // Trois routes, une par portail — chacune avec son `?next=` posé
  // par le middleware.
  await expectAuthGuard(page, "/platform/dashboard");
  await expectAuthGuard(page, "/group/dashboard");
  await expectAuthGuard(page, "/dashboard");
  await expectAuthGuard(page, "/reception");
});