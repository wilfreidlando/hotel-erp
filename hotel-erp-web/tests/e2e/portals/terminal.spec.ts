import { expect, test } from "../fixtures/auth.fixture";
import { signOut } from "../helpers/portal-helpers";

/**
 * F13 — portail Terminal (kiosque).
 *
 * Compte : `reception@hotel-erp.local` (rôle `receptionist`).
 *
 * Particularités du terminal :
 *   - pas de sidebar latérale (cf. `terminal-layout.tsx`) — toute la
 *     navigation passe par les « tuiles » d'action rapide ;
 *   - une status bar permanente expose l'indicateur de
 *     synchronisation (« En ligne » / « Hors ligne » + compteur) ;
 *   - le bouton de sortie est libellé `Sortie` (pas « Se déconnecter »).
 *
 * Limites connues :
 *   - la page `/reception` exige qu'un terminal soit enregistré sur
 *     l'établissement (cf. `reception/page.tsx:67-82`). Si aucun
 *     terminal n'est seedé, on tombe sur « Terminal non configuré »
 *     — c'est un état attendu et non une régression. Le test n'en
 *     fait pas d'assertion forte, juste la présence de la barre de
 *     statut.
 */

test("Terminal — login → écran kiosque → sortie", async ({ receptionist }) => {
  await receptionist.goto("/reception");

  // Status bar attendue — premier <header> de la page.
  const statusBar = receptionist.locator("header").first();
  await expect(statusBar).toBeVisible();

  // L'indicateur « En ligne » / « Hors ligne » est dans la status bar.
  // Au moins un des deux doit être visible selon l'état du réseau.
  await expect(
    statusBar.getByText(/en ligne|hors ligne/i).first(),
  ).toBeVisible();

  // Pas de sidebar sur ce portail.
  await expect(
    receptionist.locator('aside[aria-label*="navigation" i]'),
  ).toHaveCount(0);

  await signOut(receptionist, { terminal: true });
  await expect(receptionist).toHaveURL(/\/login/);
});