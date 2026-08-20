import { EstablishmentRolesPage } from "@/features/identity/presentation/establishment-roles-page";

/**
 * Module 4 — Page « Rôles & permissions » au périmètre établissement.
 *
 * Étape 1 fondation rôles (chantier 17, 17 août 2026) : remplace
 * l'onglet `roles` (lecture seule) de `IdentityListPage` par une
 * page mono-route qui consomme le composant partagé
 * `<RoleComposer>` (UI matrice commune aux trois portails).
 * L'onglet `roles` de l'index est remplacé par un **lien** vers
 * `/identity/roles` — évite la duplication et garde la séparation
 * entre « qui » (index) et « quoi » (rôles).
 */
export default function Page() {
  return <EstablishmentRolesPage />;
}
