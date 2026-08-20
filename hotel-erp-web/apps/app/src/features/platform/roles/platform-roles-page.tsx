"use client";

import * as React from "react";
import { Plus, Trash2, ShieldCheck, Check } from "lucide-react";
import {
  PageHeader,
  Card,
  DataTable,
  PageSpinner,
  EmptyState,
  Badge,
  Modal,
  Field,
  Input,
  Button,
  PageError,
  ConfirmDialog,
} from "@/presentation/primitives";
import {
  usePlatformRoles,
  usePlatformPermissions,
  usePlatformRolePermissions,
  useCreatePlatformRole,
  useUpdatePlatformRolePermissions,
  useDeletePlatformRole,
} from "@/features/platform/use-platform";
import type { PlatformRole, RbacPermission } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";

/**
 * Rôles & permissions — périmètre plateforme (D-046, ADR-0037).
 *
 * Les 5 rôles système restent le vocabulaire par défaut, non
 * modifiables. Un rôle personnalisé se compose librement — ajout
 * ET retrait de permissions — et se supprime, jamais les rôles
 * système. Même mécanisme que groupe/établissement (backend
 * générique), un écran propre à ce portail (règle U15 : le
 * composant ne connaît pas le niveau, mais l'écran qui le monte
 * appartient à un seul portail).
 */
export function PlatformRolesPage() {
  const { data: rolesRes, isLoading: rolesLoading, error: rolesError } = usePlatformRoles();
  const { data: permsRes, isLoading: permsLoading } = usePlatformPermissions();
  const del = useDeletePlatformRole();
  const [openCreate, setOpenCreate] = React.useState(false);
  const [editingRole, setEditingRole] = React.useState<PlatformRole | null>(null);
  const [deleting, setDeleting] = React.useState<PlatformRole | null>(null);

  const items = rolesRes ?? [];
  const grouped = permsRes?.grouped ?? {};
  const isLoading = rolesLoading || permsLoading;

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Support"
        title="Rôles & permissions"
        description="Catalogue des 5 rôles système (fixes, non modifiables) et rôles personnalisés composés librement — ajout et retrait de permissions plateforme."
        actions={
          <Button variant="gold" leftIcon={<Plus className="h-4 w-4" />} onClick={() => setOpenCreate(true)}>
            Nouveau rôle
          </Button>
        }
      />

      {isLoading && <PageSpinner label="Chargement des rôles…" />}
      {rolesError && (
        <PageError kind="load" description={friendlyApiMessage(rolesError.message)} />
      )}
      {!isLoading && !rolesError && items.length === 0 && (
        <EmptyState
          icon={<ShieldCheck className="h-6 w-6" />}
          title="Aucun rôle plateforme"
          description="Le catalogue de rôles n'a pas encore été initialisé."
        />
      )}
      {!isLoading && !rolesError && items.length > 0 && (
        <Card>
          <DataTable<PlatformRole>
            rowKey={(r) => r.id}
            rows={items}
            columns={[
              {
                key: "name",
                header: "Rôle",
                cell: (r) => (
                  <div>
                    <p className="font-medium text-ink-900">{r.name}</p>
                    {r.description && (
                      <p className="mt-0.5 line-clamp-1 text-xs text-ink-500">{r.description}</p>
                    )}
                  </div>
                ),
              },
              {
                key: "type",
                header: "Type",
                width: "120px",
                cell: (r) => (
                  <Badge variant={r.is_system ? "muted" : "info"}>
                    {r.is_system ? "Système" : "Personnalisé"}
                  </Badge>
                ),
              },
              {
                key: "permissions",
                header: "Permissions",
                width: "120px",
                align: "right",
                cell: (r) => (
                  <span className="font-mono text-sm tabular-nums text-ink-900">
                    {r.permissions_count ?? 0}
                  </span>
                ),
              },
              {
                key: "priority",
                header: "Priorité",
                width: "90px",
                align: "right",
                cell: (r) => <span className="font-mono text-xs text-ink-500">{r.priority}</span>,
              },
              {
                key: "actions",
                header: "",
                align: "right",
                cell: (r) => (
                  <div className="flex items-center justify-end gap-1">
                    <Button variant="ghost" size="sm" onClick={() => setEditingRole(r)}>
                      {r.is_system ? "Consulter" : "Composer"}
                    </Button>
                    {!r.is_system && (
                      <Button
                        variant="ghost"
                        size="sm"
                        leftIcon={<Trash2 className="h-3 w-3" />}
                        onClick={() => setDeleting(r)}
                      >
                        Supprimer
                      </Button>
                    )}
                  </div>
                ),
              },
            ]}
          />
        </Card>
      )}

      {openCreate && (
        <CreateRoleSheet
          grouped={grouped}
          existingRoles={items}
          onClose={() => setOpenCreate(false)}
        />
      )}
      {editingRole && (
        <RolePermissionsSheet
          role={editingRole}
          grouped={grouped}
          onClose={() => setEditingRole(null)}
        />
      )}

      <ConfirmDialog
        open={!!deleting}
        title="Supprimer ce rôle personnalisé ?"
        description={`« ${deleting?.name ?? ""} » sera retiré. Les utilisateurs qui le portent perdront ses permissions.`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending && del.variables === deleting?.id}
        onConfirm={() => {
          if (deleting) del.mutate(deleting.id);
          setDeleting(null);
        }}
        onClose={() => setDeleting(null)}
      />
    </div>
  );
}

function permissionMatrix(
  grouped: Record<string, RbacPermission[]>,
  checked: Set<string>,
  onToggle: (slug: string) => void,
  disabled: boolean,
) {
  const groupNames = Object.keys(grouped).sort();
  if (groupNames.length === 0) {
    return <p className="text-sm text-ink-500">Aucune permission dans ce périmètre.</p>;
  }
  return (
    <div className="flex flex-col gap-4">
      {groupNames.map((group) => (
        <div key={group}>
          <p className="mb-2 text-xs font-medium uppercase tracking-wider text-ink-500">{group}</p>
          <div className="grid grid-cols-1 gap-1.5 rounded-md border border-ink-200 bg-canvas p-3 sm:grid-cols-2">
            {(grouped[group] ?? []).map((perm) => (
              <label key={perm.slug} className="flex items-start gap-2 text-sm">
                <input
                  type="checkbox"
                  checked={checked.has(perm.slug)}
                  disabled={disabled}
                  onChange={() => onToggle(perm.slug)}
                  className="mt-0.5 h-4 w-4 rounded border-ink-300"
                />
                <span>
                  {perm.name}
                  {perm.is_sensitive && (
                    <span className="ml-1.5 text-[10px] font-medium uppercase tracking-wide text-ruby-600">
                      sensible
                    </span>
                  )}
                </span>
              </label>
            ))}
          </div>
        </div>
      ))}
    </div>
  );
}

function CreateRoleSheet({
  grouped,
  existingRoles,
  onClose,
}: {
  grouped: Record<string, RbacPermission[]>;
  existingRoles: PlatformRole[];
  onClose: () => void;
}) {
  const create = useCreatePlatformRole();
  const [name, setName] = React.useState("");
  const [description, setDescription] = React.useState("");
  const [baseOnSlug, setBaseOnSlug] = React.useState<string>("");
  const [selected, setSelected] = React.useState<Set<string>>(new Set());
  const [error, setError] = React.useState<string | null>(null);

  const systemRoles = existingRoles.filter((r) => r.is_system);

  const toggle = (slug: string) => {
    setSelected((prev) => {
      const next = new Set(prev);
      if (next.has(slug)) next.delete(slug);
      else next.add(slug);
      return next;
    });
  };

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!name.trim()) {
      setError("Nom requis.");
      return;
    }
    setError(null);
    create.mutate(
      {
        name: name.trim(),
        description: description.trim() || null,
        base_on_slug: baseOnSlug || null,
        add_permissions: Array.from(selected),
      },
      { onSuccess: onClose },
    );
  };

  return (
    <Modal size="lg" open onClose={onClose} title="Nouveau rôle plateforme">
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <div className="grid grid-cols-2 gap-4">
          <Field label="Nom" required error={error ?? undefined}>
            <Input value={name} onChange={(e) => setName(e.target.value)} placeholder="Support senior" />
          </Field>
          <Field label="Partir d'un rôle système" optional hint="Hérite ses permissions, modifiables ensuite.">
            <select
              value={baseOnSlug}
              onChange={(e) => setBaseOnSlug(e.target.value)}
              className="h-10 w-full rounded-md border border-ink-200 bg-canvas px-3 text-sm"
            >
              <option value="">Aucun — partir de zéro</option>
              {systemRoles.map((r) => (
                <option key={r.slug} value={r.slug}>
                  {r.name}
                </option>
              ))}
            </select>
          </Field>
        </div>
        <Field label="Description" optional>
          <Input
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            placeholder="Panachage support + lecture facturation…"
          />
        </Field>
        <Field
          label="Permissions ajoutées à la création"
          optional
          hint="Composition libre — vous pourrez ajouter et retirer des permissions à tout moment après création."
        >
          {permissionMatrix(grouped, selected, toggle, false)}
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={create.isPending} leftIcon={<Check className="h-4 w-4" />}>
            Créer
          </Button>
        </div>
      </form>
    </Modal>
  );
}

function RolePermissionsSheet({
  role,
  grouped,
  onClose,
}: {
  role: PlatformRole;
  grouped: Record<string, RbacPermission[]>;
  onClose: () => void;
}) {
  const { data, isLoading } = usePlatformRolePermissions(role.id);
  const update = useUpdatePlatformRolePermissions();
  const [selected, setSelected] = React.useState<Set<string> | null>(null);

  React.useEffect(() => {
    if (data) {
      setSelected(new Set(data.permissions.map((p) => p.slug)));
    }
  }, [data]);

  const toggle = (slug: string) => {
    if (role.is_system) return;
    setSelected((prev) => {
      const next = new Set(prev ?? []);
      if (next.has(slug)) next.delete(slug);
      else next.add(slug);
      return next;
    });
  };

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!selected || !data) return;
    const initial = new Set(data.permissions.map((p) => p.slug));
    const add = Array.from(selected).filter((slug) => !initial.has(slug));
    const remove = Array.from(initial).filter((slug) => !selected.has(slug));
    if (add.length === 0 && remove.length === 0) {
      onClose();
      return;
    }
    update.mutate({ id: role.id, input: { add, remove } }, { onSuccess: onClose });
  };

  return (
    <Modal
      size="lg"
      open
      onClose={onClose}
      title={role.is_system ? `Permissions de ${role.name}` : `Composer ${role.name}`}
    >
      {isLoading || !selected ? (
        <div className="px-6 pb-8 pt-6">
          <PageSpinner label="Chargement des permissions…" />
        </div>
      ) : (
        <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
          {role.is_system && (
            <p className="rounded-md border border-ink-200 bg-canvas-subtle px-3 py-2 text-xs text-ink-500">
              Rôle système — lecture seule. Pour un panachage différent, créez un rôle personnalisé
              (éventuellement à partir de celui-ci).
            </p>
          )}
          {permissionMatrix(grouped, selected, toggle, role.is_system)}
          <div className="mt-2 flex items-center justify-end gap-3">
            <Button type="button" variant="outline" onClick={onClose}>
              {role.is_system ? "Fermer" : "Annuler"}
            </Button>
            {!role.is_system && (
              <Button type="submit" variant="primary" isLoading={update.isPending} leftIcon={<Check className="h-4 w-4" />}>
                Enregistrer
              </Button>
            )}
          </div>
        </form>
      )}
    </Modal>
  );
}
