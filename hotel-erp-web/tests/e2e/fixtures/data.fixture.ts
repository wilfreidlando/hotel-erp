/**
 * Comptes de démonstration — source unique de vérité pour les tests E2E.
 *
 * Synchronisés avec `hotel-erp-api/database/seeders/` :
 *   - PlatformSeeder      → admin@hotel-erp.local   (super-admin plateforme)
 *   - IdentitySeeder      → owner@hotel-erp.local    (group_admin + establishment_admin)
 *                          + reception@hotel-erp.local (receptionist)
 *
 * Tous partagent le mot de passe de démo `Demo1234!` (cf. ADR Sprint
 * 6B-1.3, frontend `minLength=8`).
 *
 * Si un compte vient à changer côté backend, c'est ici qu'il faut
 * mettre à jour — pas dans chaque `*.spec.ts`.
 */
export const TEST_ACCOUNTS = {
  /** `is_platform_admin = true` — atterrit sur `/platform/dashboard`. */
  platformAdmin: {
    email: "admin@hotel-erp.local",
    password: "Demo1234!",
    homePath: "/platform/dashboard",
    navAriaLabel: "Navigation plateforme",
  },
  /** `group_id` + 1 établissement → atterrit sur `/dashboard` (priorité back-office). */
  groupAndEstablishmentOwner: {
    email: "owner@hotel-erp.local",
    password: "Demo1234!",
    homePath: "/dashboard",
    navAriaLabel: "Navigation principale",
    groupAriaLabel: "Navigation groupe",
  },
  /** Établissement seul, rôle `receptionist` — couvre le portail terminal. */
  receptionist: {
    email: "reception@hotel-erp.local",
    password: "Demo1234!",
    homePath: "/dashboard",
    navAriaLabel: null,
    terminalIndicator: "En ligne",
  },
} as const;

export type TestAccountKey = keyof typeof TEST_ACCOUNTS;