import { defineConfig, devices } from "@playwright/test";

/**
 * Playwright config — Hotel ERP web.
 *
 * Suit F13 (audit-portal-access-frontend-2026-08-21 §7.13) : poser la
 * suite E2E minimale qui prouve le flow login → navigation → action
 * → déconnexion pour les quatre portails, plus une garde de
 * cloisonnement.
 *
 * Pourquoi un second fichier de config Playwright ?
 * - `apps/app/playwright.config.ts` (héritage A4.4) couvre les smoke
 *   tests Sprint A4 : login + cross-tenant + offline terminal.
 * - Celui-ci porte les tests F13 (4 portails + isolation), organisés
 *   au niveau monorepo (`tests/e2e/portals/`) pour rester découvrables
 *   à côté de `tests/arch/` (vitest arch). Pas une dette technique :
 *   deux périmètres distincts, deux configs.
 *
 * En local : `hotel-erp-local-web` (Docker Compose, port 3100 sur
 * l'hôte) est démarré par `make local-up`. La baseURL par défaut
 * cible ce serveur. `reuseExistingServer: true` permet de relancer
 * la suite sans redémarrer le conteneur.
 *
 * En CI : Chantier 22 (gates CI/CD) ajoutera un job `test:e2e`
 * qui démarre `npm run dev` via `webServer.command`. Le hook est
 * déjà branché — il suffit d'ajouter le job.
 */
const PORTAL_BASE_URL = process.env.E2E_BASE_URL ?? "http://localhost:3100";

export default defineConfig({
  testDir: "./tests/e2e",
  testMatch: /\/tests\/e2e\/.*\.spec\.ts$/,
  fullyParallel: false,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  workers: process.env.CI ? 1 : undefined,
  reporter: process.env.CI
    ? [["github"], ["html", { open: "never" }]]
    : [["list"]],
  timeout: 30_000,
  expect: { timeout: 5_000 },
  use: {
    baseURL: PORTAL_BASE_URL,
    trace: "retain-on-failure",
    screenshot: "only-on-failure",
    video: "retain-on-failure",
    locale: "fr-FR",
    timezoneId: "Europe/Paris",
  },
  webServer: process.env.CI
    ? {
        command: "npm -w app run dev",
        url: PORTAL_BASE_URL,
        reuseExistingServer: false,
        timeout: 120_000,
      }
    : {
        command: "npm -w app run dev",
        url: PORTAL_BASE_URL,
        reuseExistingServer: true,
        timeout: 60_000,
      },
  projects: [
    {
      name: "chromium",
      use: { ...devices["Desktop Chrome"] },
    },
  ],
});