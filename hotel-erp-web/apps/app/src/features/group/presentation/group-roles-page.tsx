"use client";

import * as React from "react";
import Link from "next/link";
import { ArrowLeft } from "lucide-react";
import { PageHeader } from "@/presentation/primitives";
import { RoleComposer } from "@/features/rbac/presentation/RoleComposer";
import { useGroupRoles } from "@/features/group/hooks/use-group-roles";

/**
 * Module 2 (Vol.3) — Page « Rôles & permissions » au périmètre groupe.
 *
 * Étape 1 fondation rôles (chantier 17, 17 août 2026) : monte
 * `<RoleComposer>` (composant partagé, sans paramètre `scope`) avec
 * les données injectées par `useGroupRoles()`. Le composant reste
 * pur — la page porte le scope (groupe).
 *
 * Lien de retour vers le tableau de bord groupe (`/group/dashboard`)
 * — évite que l'opérateur se perde entre les portails.
 */
export function GroupRolesPage() {
  const rbac = useGroupRoles();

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
          href="/group/dashboard"
          className="inline-flex items-center gap-1.5 text-mention text-ink-muted hover:text-ink-900 transition-colors"
        >
          <ArrowLeft className="h-3.5 w-3.5" />
          Retour au tableau de bord
        </Link>
      </div>

      <PageHeader
        kicker="Module 2 (Vol.3)"
        title="Rôles & permissions"
        description="Composez les rôles de votre groupe. Sélectionnez une permission pour l'ajouter ou la retirer à un rôle. Les rôles système ne peuvent pas être supprimés."
      />

      <RoleComposer
        roles={rbac.roles}
        permissions={rbac.permissions}
        assigned={flatAssignments}
        isLoading={rbac.isLoading}
        error={rbac.error}
        onCreateRole={rbac.createRole}
        onReplaceRolePermissions={rbac.replaceRolePermissions}
        onDeleteRole={rbac.deleteRole}
      />
    </div>
  );
}
