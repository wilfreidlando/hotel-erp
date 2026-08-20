import { PlatformRolesPage } from "@/features/platform/presentation/platform-roles-page";

/**
 * Page « Rôles & permissions » au périmètre plateforme.
 *
 * La page porte le scope plateforme ; le composant partagé
 * `<RoleComposer>` reste pur (règle U15).
 */
export default function Page() {
  return <PlatformRolesPage />;
}
