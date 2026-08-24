"use client";

import * as React from "react";
import Link from "next/link";
import { ArrowLeft } from "lucide-react";
import { PageHeader } from "@/presentation/primitives";
import { RoleComposer } from "@/features/rbac/presentation/RoleComposer";
import { useEstablishmentRoles } from "@/features/identity/role-hooks";

/**
 * Module 4 — Page « Rôles & permissions » au périmètre établissement.
 *
 * Étape 1 fondation rôles (chantier 17, 17 août 2026) : monte
 * `<RoleComposer>` (composant partagé, sans paramètre `scope`) avec
 * les données injectées par `useEstablishmentRoles()`. Le composant
 * reçoit `roles`, `permissions`, `assigned`, `isLoading`, `error`,
 * `onCreateRole`, `onTogglePermission`, `onDeleteRole` — la page
 * se charge du scope (établissement), le composant reste pur
 * (règle U15).
 *
 * Lien de retour vers `/identity` (la page index « Personnel »)
 * — évite que l'opérateur se perde entre les onglets et la page
 * mono-route.
 *
 * Transformations de shape côté page (et non dans le hook) : le
 * hook `useEstablishmentRoles` renvoie l'assignation sous forme
 * `permission_ids: string[]` (agrégée par rôle, plus économique à
 * transporter), mais `<RoleComposer>` attend la forme aplatie
 * `{ role_id, permission_id }[]` pour son calcul de Set lookup.
 */
export function EstablishmentRolesPage() {
  const rbac = useEstablishmentRoles();

  // Aplatissement rôle × permission_ids → { role_id, permission_id }[].
  const flatAssignments = React.useMemo(() => {
    const rows: { role_id: string; permission_id: string }[] = [];
    for (const row of rbac.assigned) {
      for (const pid of row.permission_ids) {
        rows.push({ role_id: row.role_id, permission_id: pid });
      }
    }
    return rows;
  }, [rbac.assigned]);

  return (
    <div className="space-y-6">
      <div>
        <Link
          href="/identity"
          className="inline-flex items-center gap-1.5 text-mention text-ink-muted hover:text-ink-900 transition-colors"
        >
          <ArrowLeft className="h-3.5 w-3.5" />
          Retour au personnel
        </Link>
      </div>

      <PageHeader
        kicker="Module 4"
        title="Rôles & permissions"
        description="Composez les rôles de votre établissement. Sélectionnez une permission pour l'ajouter ou la retirer à un rôle. Les rôles système ne peuvent pas être supprimés."
      />

      <RoleComposer
        roles={rbac.roles}
        permissions={rbac.permissions}
        assigned={flatAssignments}
        isLoading={rbac.isLoading}
        error={rbac.error}
        onCreateRole={async (input) => {
          await rbac.createRole(input);
        }}
        onReplaceRolePermissions={async (input) => {
          await rbac.replaceRolePermissions(input);
        }}
        onDeleteRole={rbac.deleteRole}
      />
    </div>
  );
}
