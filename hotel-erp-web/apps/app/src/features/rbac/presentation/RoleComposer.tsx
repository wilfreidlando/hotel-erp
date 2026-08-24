"use client";

import * as React from "react";
import Link from "next/link";
import {
  ArrowRight,
  Check,
  ChevronDown,
  Lock,
  Plus,
  Save,
  Search,
  ShieldAlert,
  ShieldCheck,
  Trash2,
  X,
} from "lucide-react";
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
 * Rôles & permissions — vue matrice pour le super_admin (et tout
 * rôle portant la permission plateforme de composition libre).
 *
 * Modèle mental : on pense **rôle d'abord** (D-046).
 *
 *   1. Liste des rôles à gauche (sélectionnable).
 *   2. Détail du rôle sélectionné à droite : titre, description,
 *      suppression, et **matrice pleine** des permissions.
 *   3. Chaque case de la matrice = une permission assignable.
 *      Cocher = ajouter, décocher = retirer. Les permissions
 *      sensibles (A7) demandent confirmation.
 *
 * La sauvegarde est par lot (toutes les modifs pending sont accumulées
 * puis envoyées en un PATCH `/platform/roles/{id}/permissions`).
 *
 * Le composant ne porte pas le scope (règle U15) : c'est le portail
 * qui l'appelle qui lui injecte ses données scopées (`usePlatformRbac`,
 * `useGroupRbac`, `useEstablishmentRbac`).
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
  /**
   * ADR-0059/D-076 — uniquement le rôle admin de chaque portail.
   * Seul lui reste non modifiable ; tout autre rôle système se
   * personnalise désormais par copie transparente à la première
   * édition (fork côté serveur, invisible du geste utilisateur).
   * Vient toujours du backend — jamais une liste de slugs recopiée
   * ici (règle 6, CLAUDE.md).
   */
  is_protected: boolean;
}

export interface RoleComposerProps {
  /** Rôles du scope courant (catalogue + customs). */
  roles: RoleSummary[];
  /** Permissions du scope courant. */
  permissions: RolePermission[];
  /** Pivot rôle → permission (les IDs sont des paires). */
  assigned: { role_id: string; permission_id: string }[];
  isLoading: boolean;
  error: unknown;
  onCreateRole: (input: {
    slug: string;
    name: string;
    description?: string | null;
  }) => Promise<void>;
  /**
   * Édition de la composition. Pour respecter le modèle "rôle
   * d'abord", on envoie **toutes les permissions voulues** en un
   * seul appel : `add = [permission_ids cochées non assignées]`,
   * `remove = [permission_ids assignées non cochées]`.
   */
  onReplaceRolePermissions: (input: {
    roleId: string;
    add: string[];
    remove: string[];
  }) => Promise<void>;
  /** Suppression d'un rôle custom (jamais un rôle système). */
  onDeleteRole?: (input: { roleId: string }) => Promise<void>;
  /** Libellé « retour à la liste » (override). */
  backLabel?: string;
  /** Libellés FR. */
  labels?: Partial<{
    title: string;
    subtitle: string;
    addRole: string;
    systemRole: string;
    sensitivePermission: string;
    noSelection: string;
    selectRoleHint: string;
  }>;
}

const DEFAULT_LABELS = {
  title: "Rôles & permissions",
  subtitle:
    "Sélectionnez un rôle pour composer ses permissions. Toutes les modifications sont sauvegardées en lot.",
  addRole: "Nouveau rôle",
  systemRole: "Rôle système",
  sensitivePermission: "Sensible",
  noSelection: "Aucun rôle sélectionné",
  selectRoleHint: "Choisissez un rôle dans la liste de gauche pour voir et modifier ses permissions.",
};

export function RoleComposer({
  roles,
  permissions,
  assigned,
  isLoading,
  error,
  onCreateRole,
  onReplaceRolePermissions,
  onDeleteRole,
  backLabel,
  labels,
}: RoleComposerProps) {
  const t = { ...DEFAULT_LABELS, ...labels };
  const toast = useToast();

  const [selectedRoleId, setSelectedRoleId] = React.useState<string | null>(null);
  const [createOpen, setCreateOpen] = React.useState(false);
  const [newRole, setNewRole] = React.useState({ slug: "", name: "", description: "" });
  const [search, setSearch] = React.useState("");
  // Map<roleId, Map<permissionId, checked>> — corrige un mauvais
  // paramétrage (`Set<string>`) qui ne correspondait à aucun usage
  // réel du state : chaque valeur portée est bien une Map(permissionId
  // → booléen coché/décoché), jamais un Set.
  const [pending, setPending] = React.useState<Map<string, Map<string, boolean>>>(new Map());
  const [pendingSensitive, setPendingSensitive] = React.useState<Set<string>>(new Set());
  const [saving, setSaving] = React.useState(false);

  // Map role_id -> Set<permission_id> pour O(1) lookup.
  const assignedMap = React.useMemo(() => {
    const map = new Map<string, Set<string>>();
    for (const row of assigned) {
      if (!map.has(row.role_id)) map.set(row.role_id, new Set());
      map.get(row.role_id)!.add(row.permission_id);
    }
    return map;
  }, [assigned]);

  // Index permissions par groupe fonctionnel (la 1ère colonne du tableau).
  const byGroup = React.useMemo(() => {
    const filtered = search.trim()
      ? permissions.filter(
          (p) =>
            p.slug.toLowerCase().includes(search.toLowerCase()) ||
            p.name.toLowerCase().includes(search.toLowerCase()) ||
            (p.description ?? "").toLowerCase().includes(search.toLowerCase()),
        )
      : permissions;
    const groups = new Map<string, RolePermission[]>();
    for (const p of filtered) {
      if (!groups.has(p.group)) groups.set(p.group, []);
      groups.get(p.group)!.push(p);
    }
    for (const [, list] of groups) {
      list.sort((a, b) => a.slug.localeCompare(b.slug));
    }
    return Array.from(groups.entries()).sort((a, b) => a[0].localeCompare(b[0]));
  }, [permissions, search]);

  // Rôle sélectionné
  const selectedRole = roles.find((r) => r.id === selectedRoleId) ?? null;

  // Permissions actuellement assignées au rôle sélectionné (snapshot + pending).
  const currentAssignedIds = React.useMemo(() => {
    if (!selectedRole) return new Set<string>();
    return new Set(assignedMap.get(selectedRole.id) ?? []);
  }, [selectedRole, assignedMap]);

  // Modifs pending : Map<permissionId, true/false>
  const pendingForSelected = selectedRoleId
    ? (pending.get(selectedRoleId) ?? new Map<string, boolean>())
    : new Map<string, boolean>();

  const effectiveAssigned = React.useMemo(() => {
    const result = new Set(currentAssignedIds);
    for (const [pid, checked] of pendingForSelected.entries()) {
      if (checked) result.add(pid);
      else result.delete(pid);
    }
    return result;
  }, [currentAssignedIds, pendingForSelected]);

  const dirty = selectedRoleId ? pendingForSelected.size > 0 : false;
  const pendingAdd: string[] = [];
  const pendingRemove: string[] = [];
  if (dirty) {
    for (const [pid, checked] of pendingForSelected.entries()) {
      if (checked && !currentAssignedIds.has(pid)) pendingAdd.push(pid);
      else if (!checked && currentAssignedIds.has(pid)) pendingRemove.push(pid);
    }
  }

  const togglePermission = (permissionId: string, isSensitive: boolean) => {
    if (!selectedRoleId) return;
    // Garde en profondeur : la case est déjà désactivée pour un rôle
    // protégé, mais le rôle admin de chaque portail ne se modifie
    // jamais (ADR-0059/D-076) — le serveur refuserait de toute façon
    // (422). Tout autre rôle système se personnalise transparemment
    // (fork) — rien à bloquer ici.
    if (selectedRole?.is_protected) return;
    if (isSensitive && !pendingForSelected.has(permissionId)) {
      // Demande confirmation pour les permissions sensibles (A7).
      const currentlyAssigned = currentAssignedIds.has(permissionId);
      const wants = !currentlyAssigned; // toggle
      const ok = window.confirm(
        wants
          ? "Cette permission est sensible (engagement argent / données personnelles / sécurité). Confirmer l'ajout ?"
          : "Retirer cette permission sensible ? L'action prendra effet immédiatement.",
      );
      if (!ok) return;
    }
    setPending((prev) => {
      const next = new Map(prev);
      const rolePending = new Map(next.get(selectedRoleId) ?? new Map());
      const current = currentAssignedIds.has(permissionId);
      const nextValue = !current; // toggle from current state
      rolePending.set(permissionId, nextValue);
      next.set(selectedRoleId, rolePending);
      return next;
    });
  };

  const handleSave = async () => {
    if (!selectedRoleId || !dirty) return;
    setSaving(true);
    try {
      await onReplaceRolePermissions({
        roleId: selectedRoleId,
        add: pendingAdd,
        remove: pendingRemove,
      });
      setPending((prev) => {
        const next = new Map(prev);
        next.delete(selectedRoleId);
        return next;
      });
      toast.success("Permissions mises à jour.");
    } catch (e) {
      toast.error(friendlyApiMessage(e));
    } finally {
      setSaving(false);
    }
  };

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

  const handleDelete = async () => {
    if (!selectedRoleId || !onDeleteRole) return;
    const ok = window.confirm(
      `Supprimer le rôle « ${selectedRole?.name} » ? Cette action est irréversible.`,
    );
    if (!ok) return;
    try {
      await onDeleteRole({ roleId: selectedRoleId });
      setSelectedRoleId(null);
      toast.success("Rôle supprimé.");
    } catch (e) {
      toast.error(friendlyApiMessage(e));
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
      <div className="flex flex-wrap items-end justify-between gap-3">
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

      {/* ─── Layout 2 colonnes : liste rôles (gauche) · détail (droite) ─── */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-[280px_minmax(0,1fr)]">
        {/* Liste des rôles */}
        <Card>
          <CardHeader>
            <CardTitle className="text-sm">Rôles ({roles.length})</CardTitle>
          </CardHeader>
          <CardContent className="p-0">
            <ul className="divide-y divide-ink-100">
              {roles.map((r) => {
                const count = assignedMap.get(r.id)?.size ?? 0;
                const isDirty = pending.get(r.id)?.size ?? 0 > 0;
                return (
                  <li key={r.id}>
                    <button
                      type="button"
                      onClick={() => setSelectedRoleId(r.id)}
                      data-testid={`role-row-${r.slug}`}
                      className={cn(
                        "flex w-full items-center justify-between gap-2 px-4 py-3 text-left transition-colors hover:bg-canvas-subtle/60",
                        selectedRoleId === r.id && "bg-gold-50/40",
                      )}
                    >
                      <div className="min-w-0 flex-1">
                        <p className="flex items-center gap-2 text-sm font-medium text-ink-900">
                          {r.name}
                          {r.is_system && (
                            <Badge variant="muted" data-testid="role-system-badge">
                              {t.systemRole}
                            </Badge>
                          )}
                        </p>
                        <p className="font-mono text-[10px] text-ink-400">
                          {r.slug} · {count} perm.
                        </p>
                      </div>
                      {isDirty && (
                        <span
                          className="h-2 w-2 shrink-0 rounded-full bg-gold-500"
                          title="Modifications non sauvegardées"
                        />
                      )}
                      <ArrowRight className="h-4 w-4 shrink-0 text-ink-400" />
                    </button>
                  </li>
                );
              })}
            </ul>
          </CardContent>
        </Card>

        {/* Détail du rôle sélectionné */}
        {selectedRole ? (
          <Card>
            <CardHeader>
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0 flex-1">
                  <div className="flex items-center gap-2">
                    <CardTitle>{selectedRole.name}</CardTitle>
                    {selectedRole.is_system && <Badge variant="muted">{t.systemRole}</Badge>}
                  </div>
                  <p className="mt-1 font-mono text-xs text-ink-500">{selectedRole.slug}</p>
                  {selectedRole.description && (
                    <p className="mt-2 text-sm text-ink-700">{selectedRole.description}</p>
                  )}
                </div>
                <div className="flex items-center gap-2">
                  {!selectedRole.is_system && onDeleteRole && (
                    <Button
                      variant="outline"
                      size="sm"
                      leftIcon={<Trash2 className="h-4 w-4" />}
                      onClick={handleDelete}
                      data-testid={`role-delete-${selectedRole.slug}`}
                      aria-label={`Supprimer le rôle ${selectedRole.name}`}
                    >
                      Supprimer
                    </Button>
                  )}
                  <Button
                    variant="primary"
                    size="sm"
                    leftIcon={<Save className="h-4 w-4" />}
                    onClick={handleSave}
                    disabled={!dirty || saving}
                    isLoading={saving}
                    data-testid="role-save-button"
                  >
                    {dirty ? `Enregistrer (${pendingAdd.length + pendingRemove.length})` : "Enregistrer"}
                  </Button>
                </div>
              </div>
            </CardHeader>
            <CardContent className="space-y-4">
              {/* Seul le rôle admin de chaque portail reste non
                  modifiable (ADR-0059/D-076) : il détient déjà tout
                  le catalogue de permissions du périmètre. Tout autre
                  rôle système se personnalise directement — la
                  sauvegarde déclenche silencieusement une copie
                  propre à cet établissement/groupe côté serveur. */}
              {selectedRole.is_protected && (
                <div className="rounded-md border border-ink-200 bg-canvas-subtle/40 px-3 py-2 text-sm text-ink-600">
                  Ce rôle porte déjà l'ensemble des permissions du périmètre et ne peut pas
                  être modifié.
                </div>
              )}

              {/* Recherche dans la matrice */}
              <div className="relative">
                <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                <input
                  type="search"
                  value={search}
                  onChange={(e) => setSearch(e.target.value)}
                  placeholder="Rechercher une permission…"
                  className="h-9 w-full rounded-md border border-ink-200 bg-canvas pl-9 pr-3 text-sm focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20"
                />
              </div>

              {/* Matrice de permissions groupées */}
              {byGroup.length === 0 ? (
                <p className="py-4 text-sm italic text-ink-400">
                  Aucune permission ne correspond à votre recherche.
                </p>
              ) : (
                <div className="space-y-5">
                  {byGroup.map(([groupName, perms]) => (
                    <div key={groupName} className="space-y-2">
                      <header className="flex items-center gap-2">
                        <h4 className="text-label font-medium uppercase tracking-wider text-ink-500">
                          {groupName}
                        </h4>
                        <span className="font-mono text-xs text-ink-400">
                          {perms.length}
                        </span>
                      </header>
                      <div className="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-3">
                        {perms.map((perm) => {
                          const checked = effectiveAssigned.has(perm.id);
                          const isPending = pendingForSelected.has(perm.id);
                          const wasAssigned = currentAssignedIds.has(perm.id);
                          return (
                            <label
                              key={perm.id}
                              className={cn(
                                "flex items-start gap-3 rounded-md border p-3 transition-colors",
                                selectedRole.is_protected
                                  ? "cursor-not-allowed opacity-60"
                                  : "cursor-pointer",
                                checked
                                  ? "border-gold-300 bg-gold-50/30"
                                  : "border-ink-200 bg-canvas hover:bg-canvas-subtle/40",
                                isPending && "ring-2 ring-gold-500/30",
                              )}
                              data-testid={`permission-${perm.slug}`}
                            >
                              <input
                                type="checkbox"
                                checked={checked}
                                disabled={selectedRole.is_protected}
                                onChange={() => togglePermission(perm.id, perm.is_sensitive)}
                                className="mt-0.5 h-4 w-4 shrink-0 rounded border-ink-300 text-gold-600 focus:ring-gold-500 disabled:cursor-not-allowed"
                                data-testid={`permission-${perm.slug}-checkbox`}
                              />
                              <div className="min-w-0 flex-1">
                                <div className="flex items-center gap-2">
                                  <span className="text-sm font-medium text-ink-900">
                                    {perm.name}
                                  </span>
                                  {perm.is_sensitive && (
                                    <Badge variant="warning" data-testid="permission-sensitive-badge">
                                      <ShieldAlert className="mr-1 h-3 w-3" />
                                      {t.sensitivePermission}
                                    </Badge>
                                  )}
                                  {isPending && checked !== wasAssigned && (
                                    <Badge variant="info">
                                      {checked ? "+ ajouter" : "− retirer"}
                                    </Badge>
                                  )}
                                </div>
                                <p className="mt-1 font-mono text-[10px] text-ink-500">
                                  {perm.slug}
                                </p>
                                {perm.description && (
                                  <p className="mt-1 text-xs leading-relaxed text-ink-600">
                                    {perm.description}
                                  </p>
                                )}
                              </div>
                            </label>
                          );
                        })}
                      </div>
                    </div>
                  ))}
                </div>
              )}

              {/* Footer sticky : état de la modif */}
              {dirty && (
                <div className="sticky bottom-0 -mx-6 -mb-6 mt-6 flex items-center justify-between gap-3 border-t border-ink-200 bg-canvas-subtle/40 px-6 py-3">
                  <p className="text-xs text-ink-500">
                    {pendingAdd.length} ajout · {pendingRemove.length} retrait
                  </p>
                  <div className="flex items-center gap-2">
                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={() => {
                        setPending((prev) => {
                          const next = new Map(prev);
                          next.delete(selectedRoleId!);
                          return next;
                        });
                      }}
                    >
                      Annuler
                    </Button>
                    <Button
                      variant="primary"
                      size="sm"
                      leftIcon={<Save className="h-4 w-4" />}
                      onClick={handleSave}
                      disabled={saving}
                      isLoading={saving}
                      data-testid="role-save-button-footer"
                    >
                      Enregistrer
                    </Button>
                  </div>
                </div>
              )}
            </CardContent>
          </Card>
        ) : (
          <Card>
            <CardContent className="flex flex-col items-center justify-center gap-3 py-16 text-center">
              <ShieldCheck className="h-10 w-10 text-ink-300" />
              <p className="text-sm text-ink-500">{t.selectRoleHint}</p>
            </CardContent>
          </Card>
        )}
      </div>

      {/* Sheet de création de rôle */}
      {createOpen && (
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
      )}
    </div>
  );
}
