"use client";

import * as React from "react";
import Link from "next/link";
import { ArrowLeft } from "lucide-react";
import { PageHeader } from "@/presentation/primitives";
import { RoleComposer } from "@/features/rbac/presentation/RoleComposer";
import { usePlatformRbac } from "@/features/platform/use-platform";

/**
 * Page « Rôles & permissions » au périmètre plateforme.
 *
 * Étape 1 fondation rôles (chantier 17, 17 août 2026) : la page
 * existante (`platform-roles-page.tsx`) implémentait sa propre
 * matrice non-typée. Migration vers `<RoleComposer>` (composant
 * partagé) pour respecter la règle U15 — un seul composant pour
 * les trois portails, sans paramètre `scope`.
 *
 * La page garde la responsabilité du scope (plateforme), le
 * composant reste pur.
 */
export function PlatformRolesPage() {
  const rbac = usePlatformRbac();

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
          href="/platform/dashboard"
          className="inline-flex items-center gap-1.5 text-mention text-ink-muted hover:text-ink-900 transition-colors"
        >
          <ArrowLeft className="h-3.5 w-3.5" />
          Retour au tableau de bord
        </Link>
      </div>

      <PageHeader
        kicker="Module plateforme"
        title="Rôles & permissions"
        description="Composez les rôles plateforme. Les 5 rôles système (super_admin, commercial_editor, support_platform, finance_editor, engineering_platform) sont seedés et non supprimables. Vous pouvez composer librement les rôles personnalisés (ajout / retrait de permissions)."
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
