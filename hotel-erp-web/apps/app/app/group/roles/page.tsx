import { GroupRolesPage } from "@/features/group/presentation/group-roles-page";

/**
 * Module 2 (Vol.3) — Page « Rôles & permissions » au périmètre groupe.
 *
 * Étape 1 fondation rôles (chantier 17, 17 août 2026) : la
 * gestion des rôles et de leurs permissions au périmètre groupe
 * suit le même pattern qu'établissement (`/(backoffice)/identity/roles`)
 * et plateforme (`/platform/roles` après migration). Le composant
 * partagé `<RoleComposer>` est monté avec les données injectées
 * par `useGroupRoles()`. Le scope reste un choix de page, jamais
 * une propriété du composant (règle U15).
 */
export default function Page() {
  return <GroupRolesPage />;
}
