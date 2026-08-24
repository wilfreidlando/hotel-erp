import { GroupShell } from "@/presentation/layouts/group/group-shell";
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
 *
 * Corrigé (Chantier 26, même défaut que SA-É10 côté plateforme) :
 * cette route ne s'enveloppait pas dans `<GroupShell>` — contrairement
 * à ses pages sœurs (`members`, `establishments`, `brands`…) —
 * navigation absente au clic.
 */
export default function Page() {
  return (
    <GroupShell>
      <GroupRolesPage />
    </GroupShell>
  );
}
