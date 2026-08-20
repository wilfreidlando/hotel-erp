"use client";

import * as React from "react";
import { ArrowRight, Plus, Save, Trash2, X } from "lucide-react";
import {
  Badge,
  Button,
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  useToast,
} from "@/presentation/primitives";
import { cn } from "@hotel-erp/utils";
import { friendlyApiMessage } from "@/presentation/use-api-error";

/**
 * Étape 1 fondation rôles (chantier 17, 17 août 2026) — composant
 * partagé pour la gestion des rôles et de leurs permissions.
 *
 * Sans paramètre `scope` dans la signature (règle U15 — un composant
 * partagé ne connaît jamais le niveau qui l'utilise). Le **portail**
 * qui monte `<RoleComposer>` lui injecte les données scopées
 * (rôles, permissions, pivot) via les **props** ; le composant
 * `_render_` sans conditionner sur le scope.
 *
 * Trois usages :
 *
 *   1. Plateforme — `/platform/roles` appelle :
 *      `const ds = usePlatformRoles();` puis passe
 *      `<RoleComposer roles={ds.roles} {...ds} />`.
 *
 *   2. Groupe — `/group/roles` appelle :
 *      `const ds = useGroupRoles();` puis passe
 *      `<RoleComposer roles={ds.roles} {...ds} />`.
 *
 *   3. Établissement — `/(backoffice)/identity/roles` appelle :
 *      `const ds = useEstablishmentRoles();` puis passe
 *      `<RoleComposer roles={ds.roles} {...ds} />`.
 *
 * Le composant ne sait pas qui l'appelle. Il sait juste dessiner
 * une matrice, créer, éditer, supprimer.
 */

export interface RolePermission {
  id: string;
  slug: string;
  name: string;
  group: string;
  description: string | null;
  is_sensitive: boolean;
}

export interface RoleSummary {
  id: string;
  slug: string;
  name: string;
  description: string | null;
  is_system: boolean;
}

export interface RoleComposerProps {
  /** Rôles du scope courant (catalogue + customs). */
  roles: RoleSummary[];
  /** Permissions du scope courant. */
  permissions: RolePermission[];
  /** Pivot rôle → permission (les IDs sont des paires). */
  assigned: { role_id: string; permission_id: string }[];
  /** Sets dérivés pour O(1) lookup — `id_role_has[roleId] = Set<permissionId>`. */
  isLoading: boolean;
  error: unknown;
  /** Création d'un rôle custom — appelée à la soumission du sheet. */
  onCreateRole: (input: { slug: string; name: string; description?: string | null }) => Promise<void>;
  /** Édition de la composition : ajout / retrait d'une permission. */
  onTogglePermission: (input: {
    roleId: string;
    permissionId: string;
    currentlyAssigned: boolean;
  }) => Promise<void>;
  /** Suppression d'un rôle custom uniquement (les rôles `is_system` ne sont pas supprimables). */
  onDeleteRole: (input: { roleId: string }) => Promise<void>;
  /** Libellés FR optionnels (sinon, défauts). */
  labels?: Partial<{
    title: string;
    subtitle: string;
    addRole: string;
    systemRole: string;
    sensitivePermission: string;
  }>;
}

const DEFAULT_LABELS = {
  title: "Rôles & permissions",
  subtitle: "Composez les rôles de votre périmètre. Sélectionnez une permission pour l'ajouter ou la retirer.",
  addRole: "Nouveau rôle",
  systemRole: "Rôle système",
  sensitivePermission: "Sensible",
};

export function RoleComposer({
  roles,
  permissions,
  assigned,
  isLoading,
  error,
  onCreateRole,
  onTogglePermission,
  onDeleteRole,
  labels,
}: RoleComposerProps) {
  const t = { ...DEFAULT_LABELS, ...labels };
  const toast = useToast();

  const [createOpen, setCreateOpen] = React.useState(false);
  const [newRole, setNewRole] = React.useState({ slug: "", name: "", description: "" });

  const rolePermissionsMap = React.useMemo(() => {
    const map = new Map<string, Set<string>>();
    for (const row of assigned) {
      if (!map.has(row.role_id)) map.set(row.role_id, new Set());
      map.get(row.role_id)!.add(row.permission_id);
    }
    return map;
  }, [assigned]);

  const permissionBySlug = React.useMemo(() => {
    const map = new Map<string, RolePermission>();
    for (const p of permissions) map.set(p.slug, p);
    return map;
  }, [permissions]);

  const byGroup = React.useMemo(() => {
    const groups = new Map<string, RolePermission[]>();
    for (const p of permissions) {
      if (!groups.has(p.group)) groups.set(p.group, []);
      groups.get(p.group)!.push(p);
    }
    for (const [, list] of groups) {
      list.sort((a, b) => a.slug.localeCompare(b.slug));
    }
    return Array.from(groups.entries()).sort((a, b) => a[0].localeCompare(b[0]));
  }, [permissions]);

  const handleCreate = async () => {
    if (!newRole.slug || !newRole.name) {
      toast.error("L'identifiant et le nom sont obligatoires.");
      return;
    }
    try {
      await onCreateRole({
        slug: newRole.slug,
        name: newRole.name,
        description: newRole.description || undefined,
      });
      setNewRole({ slug: "", name: "", description: "" });
      setCreateOpen(false);
      toast.success("Rôle créé.");
    } catch (e) {
      toast.error(friendlyApiMessage(e, "la création du rôle"));
    }
  };

  if (isLoading) {
    return (
      <Card>
        <CardContent className="p-6">
          <p className="text-sm text-ink-500">Chargement…</p>
        </CardContent>
      </Card>
    );
  }

  if (error) {
    return (
      <Card>
        <CardContent className="p-6">
          <p className="text-sm text-ruby-600">
            Erreur lors du chargement des rôles.
          </p>
        </CardContent>
      </Card>
    );
  }

  return (
    <div className="space-y-6">
      <Card>
        <CardHeader>
          <div className="flex items-center justify-between gap-3">
            <div>
              <CardTitle>{t.title}</CardTitle>
              <p className="mt-1 text-sm text-ink-500">{t.subtitle}</p>
            </div>
            <Button
              variant="gold"
              size="sm"
              leftIcon={<Plus className="h-4 w-4" />}
              onClick={() => setCreateOpen(true)}
              data-testid="role-create-button"
            >
              {t.addRole}
            </Button>
          </div>
        </CardHeader>
        <CardContent className="space-y-6">
          {/* Tableau des rôles existants */}
          <div className="overflow-hidden rounded-md border border-ink-200">
            <table className="w-full">
              <thead className="bg-canvas-subtle">
                <tr>
                  <th className="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                    Rôle
                  </th>
                  <th className="px-4 py-2 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                    Permissions
                  </th>
                  <th className="px-4 py-2 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                    Actions
                  </th>
                </tr>
              </thead>
              <tbody className="divide-y divide-ink-100">
                {roles.map((role) => {
                  const set = rolePermissionsMap.get(role.id) ?? new Set<string>();
                  return (
                    <tr key={role.id} data-testid={`role-row-${role.slug}`}>
                      <td className="px-4 py-3">
                        <div className="flex items-center gap-2">
                          <span className="font-medium text-ink-900">
                            {role.name}
                          </span>
                          {role.is_system ? (
                            <Badge variant="muted" data-testid="role-system-badge">
                              {t.systemRole}
                            </Badge>
                          ) : null}
                        </div>
                        {role.description ? (
                          <p className="mt-0.5 text-xs text-ink-500">
                            {role.description}
                          </p>
                        ) : null}
                      </td>
                      <td className="px-4 py-3 text-right font-mono text-xs text-ink-700 tabular-nums">
                        {set.size}
                      </td>
                      <td className="px-4 py-3 text-right">
                        {role.is_system ? null : (
                          <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => onDeleteRole({ roleId: role.id })}
                            data-testid={`role-delete-${role.slug}`}
                            aria-label={`Supprimer le rôle ${role.name}`}
                          >
                            <Trash2 className="h-4 w-4" />
                          </Button>
                        )}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>

          {/* Matrice rôle × permission */}
          <div className="space-y-6">
            <h3 className="text-section-title text-ink-900">Matrice des permissions</h3>
            {byGroup.map(([group, perms]) => (
              <div key={group} className="space-y-2">
                <header className="flex items-center gap-2">
                  <h4 className="text-label font-medium uppercase tracking-wider text-ink-500">
                    {group}
                  </h4>
                  <span className="font-mono text-xs text-ink-400 tabular-nums">
                    {perms.length}
                  </span>
                </header>
                <div className="grid grid-cols-1 gap-2 md:grid-cols-2 lg:grid-cols-3">
                  {perms.map((perm) => (
                    <PermissionChip
                      key={perm.slug}
                      permission={perm}
                      byRole={(roleId) =>
                        (rolePermissionsMap.get(roleId) ?? new Set<string>())
                          .has(perm.id)
                      }
                      roles={roles}
                      onTogglePermission={onTogglePermission}
                      sensitiveLabel={t.sensitivePermission}
                    />
                  ))}
                </div>
              </div>
            ))}
          </div>
        </CardContent>
      </Card>

      {createOpen ? (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-ink-950/40 backdrop-blur-sm">
          <div className="w-full max-w-md rounded-lg border border-ink-200 bg-paper-raised shadow-lg">
            <div className="flex items-center justify-between border-b border-ink-100 px-5 py-3">
              <h3 className="text-section-title text-ink-900">{t.addRole}</h3>
              <button
                type="button"
                onClick={() => setCreateOpen(false)}
                aria-label="Fermer"
                className="text-ink-500 hover:text-ink-900"
              >
                <X className="h-4 w-4" />
              </button>
            </div>
            <div className="space-y-3 px-5 py-4">
              <label className="block">
                <span className="text-label text-ink-700">Identifiant</span>
                <input
                  value={newRole.slug}
                  onChange={(e) => setNewRole({ ...newRole, slug: e.target.value })}
                  className="mt-1 w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm font-mono"
                  placeholder="ex: receptionniste_nuit"
                  data-testid="role-slug-input"
                />
              </label>
              <label className="block">
                <span className="text-label text-ink-700">Nom</span>
                <input
                  value={newRole.name}
                  onChange={(e) => setNewRole({ ...newRole, name: e.target.value })}
                  className="mt-1 w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm"
                  placeholder="Rôle personnalisé"
                  data-testid="role-name-input"
                />
              </label>
              <label className="block">
                <span className="text-label text-ink-700">Description (optionnel)</span>
                <textarea
                  value={newRole.description}
                  onChange={(e) => setNewRole({ ...newRole, description: e.target.value })}
                  className="mt-1 w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm"
                  rows={2}
                />
              </label>
            </div>
            <div className="flex items-center justify-end gap-2 border-t border-ink-100 bg-canvas-subtle px-5 py-3">
              <Button variant="outline" onClick={() => setCreateOpen(false)}>
                Annuler
              </Button>
              <Button
                variant="primary"
                leftIcon={<Save className="h-4 w-4" />}
                onClick={handleCreate}
                data-testid="role-save-button"
              >
                Créer
              </Button>
            </div>
          </div>
        </div>
      ) : null}
    </div>
  );
}

function PermissionChip({
  permission,
  byRole,
  roles,
  onTogglePermission,
  sensitiveLabel,
}: {
  permission: RolePermission;
  byRole: (roleId: string) => boolean;
  roles: RoleSummary[];
  onTogglePermission: (input: {
    roleId: string;
    permissionId: string;
    currentlyAssigned: boolean;
  }) => void;
  /** Libellé localisé « sensible » — reçu du parent. */
  sensitiveLabel: string;
}) {
  const [open, setOpen] = React.useState(false);
  return (
    <div
      className={cn(
        "rounded-md border border-ink-200 bg-paper-raised p-3",
        permission.is_sensitive && "border-amber-200 bg-amber-50/30",
      )}
      data-testid={`permission-${permission.slug}`}
    >
      <div className="flex items-start justify-between gap-2">
        <div className="min-w-0 flex-1">
          <div className="flex items-center gap-2">
            <span className="text-sm font-medium text-ink-900">{permission.name}</span>
            {permission.is_sensitive ? (
              <Badge variant="warning">{sensitiveLabel}</Badge>
            ) : null}
          </div>
          <p className="mt-1 text-xs text-ink-500">{permission.description}</p>
        </div>
        <button
          type="button"
          onClick={() => setOpen(!open)}
          className="text-xs font-medium text-gold-600 hover:text-gold-700"
          aria-expanded={open}
        >
          {open ? "Fermer" : "Assigner"}
        </button>
      </div>
      {open ? (
        <div className="mt-3 space-y-1 border-t border-ink-100 pt-2">
          {roles.map((role) => {
            const assigned = byRole(role.id);
            return (
              <label
                key={role.id}
                className="flex items-center justify-between gap-2 text-xs"
              >
                <span className="font-medium text-ink-700">{role.name}</span>
                <input
                  type="checkbox"
                  checked={assigned}
                  onChange={() =>
                    onTogglePermission({
                      roleId: role.id,
                      permissionId: permission.id,
                      currentlyAssigned: assigned,
                    })
                  }
                  className="h-4 w-4 rounded border-ink-300 text-gold-600 focus:ring-gold-500"
                  data-testid={`permission-${permission.slug}-role-${role.slug}`}
                />
              </label>
            );
          })}
        </div>
      ) : null}
    </div>
  );
}

