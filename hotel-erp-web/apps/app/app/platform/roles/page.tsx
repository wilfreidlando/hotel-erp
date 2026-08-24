import { PlatformShell } from "@/presentation/layouts/platform/platform-shell";
import { PlatformRolesPage } from "@/features/platform/presentation/platform-roles-page";

/**
 * Page « Rôles & permissions » au périmètre plateforme.
 *
 * La page porte le scope plateforme ; le composant partagé
 * `<RoleComposer>` reste pur (règle U15).
 *
 * SA-É10 (fermé, Chantier 26) : cette route ne s'enveloppait pas
 * dans `<PlatformShell>`, contrairement aux dix autres routes du
 * portail — la navigation disparaissait entièrement au clic.
 */
export default function Page() {
  return (
    <PlatformShell
      breadcrumbs={[
        { label: "Support", href: "/platform/support" },
        { label: "Rôles & permissions" },
      ]}
    >
      <PlatformRolesPage />
    </PlatformShell>
  );
}
