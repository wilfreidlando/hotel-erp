"use client";

import * as React from "react";
import Link from "next/link";
import {
  ArrowRight,
  Plus,
  Trash2,
  KeyRound,
  Search,
  ShieldCheck,
  UserCog,
  Mail,
  Send,
  Clock,
  Lock,
  Unlock,
} from "lucide-react";
import {
  PageHeader,
  Button,
  Input,
  Select,
  Card,
  CardContent,
  Badge,
  PageSpinner,
  EmptyState,
  Modal,
  Field,
  Tabs,
  TabsList,
  TabsTrigger,
  TabsContent,
  Avatar,
  Textarea,
  PageError,
  ConfirmDialog,
} from "@/presentation/primitives";
import { useEstablishmentId } from "@hotel-erp/state";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import {
  useUserList,
  useCurrentUser,
  useCreateUser,
  useDeleteUser,
  useChangeUserPassword,
  useSessions,
  useRevokeSession,
  useRevokeOtherSessions,
} from "../hooks";
import {
  useRoleList,
  useAssignRole,
  useRevokeRole,
  useRolePermissionsFor,
  usePermissionOverrides,
  useGrantPermissionOverride,
  useRevokePermissionOverride,
} from "../role-hooks";
import {
  useInvitationList,
  useCreateInvitation,
  useRevokeInvitation,
} from "../invitation-hooks";
import type {
  Invitation,
  Role,
  UUID,
  User,
  UserRoleBinding,
} from "@hotel-erp/domain-types";

/**
 * Module 4 — Identity center.
 *
 * Tabs:
 *   - Utilisateurs  : admin CRUD on /users
 *   - Rôles         : assignation/révocation de rôle par utilisateur
 *                      (le CRUD du rôle lui-même vit sur /identity/roles,
 *                      `EstablishmentRolesPage` + `RoleComposer`)
 *   - Invitations   : invitations en attente
 *   - Sessions      : self-service session revocation (/sessions)
 *
 * ⚠ The backend `UserController` accepts `me/self` semantics; the
 * `/auth/me` endpoint is reserved for the bearer session. Creation,
 * update, password change, and deletion all live under `/users`.
 */
export function IdentityListPage() {
  const [tab, setTab] = React.useState("users");

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 4"
        title="Identité & accès"
        description="Utilisateurs, sessions actives et politique de sécurité. L'authentification repose sur Sanctum + MFA TOTP."
      />

      <Tabs value={tab} onValueChange={setTab}>
        <TabsList>
          <TabsTrigger value="users">Utilisateurs</TabsTrigger>
          <TabsTrigger value="roles">Rôles</TabsTrigger>
          <TabsTrigger value="invitations">Invitations</TabsTrigger>
          <TabsTrigger value="sessions">Sessions</TabsTrigger>
        </TabsList>
        <TabsContent value="users" className="mt-6">
          <UsersTab />
        </TabsContent>
        <TabsContent value="roles" className="mt-6">
          <RolesTab />
        </TabsContent>
        <TabsContent value="invitations" className="mt-6">
          <InvitationsTab />
        </TabsContent>
        <TabsContent value="sessions" className="mt-6">
          <SessionsTab />
        </TabsContent>
      </Tabs>
    </div>
  );
}

function UsersTab() {
  const [search, setSearch] = React.useState("");
  const [openCreate, setOpenCreate] = React.useState(false);
  const [deleting, setDeleting] = React.useState<User | null>(null);
  const { data, isLoading, error } = useUserList({
    search: search || undefined,
  });
  const del = useDeleteUser();

  const items = data?.data ?? [];

  return (
    <>
      <Card>
        <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
          <div className="relative flex-1">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
            <Input
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="Rechercher par email ou nom…"
              className="pl-9"
            />
          </div>
          <Button
            variant="gold"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => setOpenCreate(true)}
          >
            Nouvel utilisateur
          </Button>
        </CardContent>
      </Card>

      <p className="text-xs text-ink-500">
        <span className="font-mono tabular-nums text-ink-900">{items.length}</span> utilisateur{items.length > 1 ? "s" : ""}
      </p>

      {isLoading && <PageSpinner label="Chargement des utilisateurs…" />}
      {error && (
        <PageError kind="load" description={friendlyApiMessage(error)} />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          title="Aucun utilisateur"
          description="Aucun utilisateur ne correspond."
        />
      )}
      {!isLoading && !error && items.length > 0 && (
        <Card>
          <table className="w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Utilisateur
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Email
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Rôle
                </th>
                <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {items.map((u) => (
                <UserRow
                  key={u.id}
                  user={u}
                  onDelete={() => setDeleting(u)}
                />
              ))}
            </tbody>
          </table>
        </Card>
      )}

      {openCreate && <CreateUserSheet onClose={() => setOpenCreate(false)} />}

      <ConfirmDialog
        open={!!deleting}
        title="Supprimer cet utilisateur ?"
        description={`« ${deleting?.name ?? ""} » perdra l'accès. Les actions en main courante restent visibles.`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending}
        onConfirm={() => {
          if (deleting) del.mutate(deleting.id);
          setDeleting(null);
        }}
        onClose={() => setDeleting(null)}
      />
    </>
  );
}

function UserRow({ user, onDelete }: { user: User; onDelete: () => void }) {
  const [pwOpen, setPwOpen] = React.useState(false);
  const [rolesOpen, setRolesOpen] = React.useState(false);
  const isPlatformAdmin = user.is_platform_admin ?? false;
  return (
    <tr className="transition-colors hover:bg-canvas-subtle/60">
      <td className="px-6 py-4">
        <div className="flex items-center gap-3">
          <Avatar name={user.name} size="sm" />
          <span className="font-medium text-ink-900">{user.name}</span>
        </div>
      </td>
      <td className="px-6 py-4 font-mono text-xs text-ink-700">{user.email}</td>
      <td className="px-6 py-4">
        {isPlatformAdmin ? (
          <Badge variant="gold">
            <ShieldCheck className="mr-1 h-3 w-3" />
            Plateforme
          </Badge>
        ) : (
          <Badge variant="muted">Compte standard</Badge>
        )}
      </td>
      <td className="px-6 py-4">
        <div className="flex items-center justify-end gap-2">
          <Button
            variant="ghost"
            size="sm"
            leftIcon={<UserCog className="h-3 w-3" />}
            onClick={() => setRolesOpen(true)}
          >
            Rôles
          </Button>
          <Button
            variant="ghost"
            size="sm"
            leftIcon={<KeyRound className="h-3 w-3" />}
            onClick={() => setPwOpen(true)}
          >
            Mot de passe
          </Button>
          <Button variant="ghost" size="sm" leftIcon={<Trash2 className="h-3 w-3" />} onClick={onDelete}>
            Supprimer
          </Button>
        </div>
      </td>
      {pwOpen && (
        <ChangePasswordSheet user={user} onClose={() => setPwOpen(false)} />
      )}
      {rolesOpen && (
        <ManageRolesSheet user={user} onClose={() => setRolesOpen(false)} />
      )}
    </tr>
  );
}

function CreateUserSheet({ onClose }: { onClose: () => void }) {
  const create = useCreateUser();
  const [name, setName] = React.useState("");
  const [email, setEmail] = React.useState("");
  const [password, setPassword] = React.useState("");
  const [errors, setErrors] = React.useState<Record<string, string>>({});

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    const local: Record<string, string> = {};
    if (!name.trim()) local.name = "Nom requis.";
    if (!email.trim() || !email.includes("@")) local.email = "Email invalide.";
    if (password && password.length < 8)
      local.password = "Minimum 8 caractères (ou laissez vide pour une invitation).";
    setErrors(local);
    if (Object.keys(local).length > 0) return;
    create.mutate(
      {
        name: name.trim(),
        email: email.trim(),
        password: password || undefined,
        locale: "fr",
      },
      { onSuccess: () => onClose() },
    );
  };

  return (
    <Modal size="lg" open onClose={onClose} title="Nouvel utilisateur">
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <Field label="Nom complet" required error={errors.name}>
          <Input
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="Camille Durand"
            invalid={!!errors.name}
          />
        </Field>
        <Field label="Email" required error={errors.email}>
          <Input
            type="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder="camille@example.com"
            invalid={!!errors.email}
          />
        </Field>
        <Field
          label="Mot de passe initial"
          optional
          hint="Laissez vide pour envoyer une invitation par email."
          error={errors.password}
        >
          <Input
            type="password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
          />
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={create.isPending}>
            Créer
          </Button>
        </div>
      </form>
    </Modal>
  );
}

function ChangePasswordSheet({
  user,
  onClose,
}: {
  user: User;
  onClose: () => void;
}) {
  const change = useChangeUserPassword();
  const [current, setCurrent] = React.useState("");
  const [next, setNext] = React.useState("");
  const [confirm, setConfirm] = React.useState("");
  const [errors, setErrors] = React.useState<Record<string, string>>({});

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    const local: Record<string, string> = {};
    if (current.length < 1) local.current_password = "Mot de passe actuel requis.";
    if (next.length < 8) local.new_password = "Minimum 8 caractères.";
    if (next !== confirm) local.confirm = "Les mots de passe ne correspondent pas.";
    setErrors(local);
    if (Object.keys(local).length > 0) return;
    change.mutate(
      {
        id: user.id,
        args: { current_password: current, new_password: next },
      },
      { onSuccess: () => onClose() },
    );
  };

  return (
    <Modal size="lg"
      open
      onClose={onClose}
      title={`Changer le mot de passe de ${user.name}`}
      description="Action sensible — l'utilisateur devra se reconnecter avec le nouveau mot de passe."
    >
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <Field label="Mot de passe actuel" required error={errors.current_password}>
          <Input
            type="password"
            value={current}
            onChange={(e) => setCurrent(e.target.value)}
            invalid={!!errors.current_password}
            autoComplete="current-password"
          />
        </Field>
        <Field label="Nouveau mot de passe" required error={errors.new_password}>
          <Input
            type="password"
            value={next}
            onChange={(e) => setNext(e.target.value)}
            invalid={!!errors.new_password}
            autoComplete="new-password"
          />
        </Field>
        <Field label="Confirmation" required error={errors.confirm}>
          <Input
            type="password"
            value={confirm}
            onChange={(e) => setConfirm(e.target.value)}
            invalid={!!errors.confirm}
            autoComplete="new-password"
          />
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={change.isPending}>
            Mettre à jour
          </Button>
        </div>
      </form>
    </Modal>
  );
}

function SessionsTab() {
  const { data, isLoading, error } = useSessions();
  const revokeOther = useRevokeOtherSessions();
  const revoke = useRevokeSession();
  const me = useCurrentUser();
  const items = data?.data ?? [];

  const currentSessionId = me.data?.id ?? null;

  return (
    <>
      <Card>
        <CardContent className="flex items-center justify-between p-5">
          <div>
            <p className="text-sm text-ink-900">
              {items.length} session{items.length > 1 ? "s" : ""} active{items.length > 1 ? "s" : ""}.
            </p>
            <p className="mt-1 text-xs text-ink-500">
              Révoquez toutes les autres sessions si vous soupçonnez un
              accès non autorisé.
            </p>
          </div>
          <Button
            variant="outline"
            onClick={() => revokeOther.mutate()}
            isLoading={revokeOther.isPending}
          >
            Révoquer les autres
          </Button>
        </CardContent>
      </Card>

      {isLoading && <PageSpinner />}
      {error && (
        <EmptyState
          title="Erreur"
          description={friendlyApiMessage(error, "le chargement des sessions")}
        />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState title="Aucune session active" />
      )}
      {!isLoading && items.length > 0 && (
        <Card>
          <table className="w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Appareil
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  IP
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Dernière activité
                </th>
                <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {items.map((s) => (
                <tr key={s.id}>
                  <td className="px-6 py-3 text-sm text-ink-900">
                    {s.device_name ?? "—"}
                    {currentSessionId === s.id && (
                      <Badge variant="success">Cette session</Badge>
                    )}
                  </td>
                  <td className="px-6 py-3 font-mono text-xs text-ink-500">
                    {s.ip_address ?? "—"}
                  </td>
                  <td className="px-6 py-3 text-xs text-ink-500">
                    {s.last_used_at
                      ? new Date(s.last_used_at).toLocaleString("fr-FR")
                      : "—"}
                  </td>
                  <td className="px-6 py-3 text-right">
                    {currentSessionId !== s.id && (
                      <Button
                        variant="ghost"
                        size="sm"
                        leftIcon={<Trash2 className="h-3 w-3" />}
                        onClick={() => revoke.mutate(s.id)}
                      >
                        Révoquer
                      </Button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </Card>
      )}
    </>
  );
}

// ---- Roles tab (catalogue) --------------------------------------------

function RolesTab() {
  // Étape 1 fondation rôles (chantier 17, 17 août 2026) : la
  // gestion des rôles et de leurs permissions a été sortie vers
  // une page mono-route `/identity/roles` qui consomme
  // `<RoleComposer>` (composant partagé, sans scope). L'onglet
  // « Rôles » de l'index « Personnel » sert désormais de porte
  // d'entrée — un seul clic pour atteindre la matrice.
  const { data: roleAssignments } = useRoleList();
  const roleCount = roleAssignments?.data?.length ?? 0;

  return (
    <Card>
      <CardContent className="p-6 space-y-4">
        <p className="text-sm text-ink-700">
          Composez les rôles de votre établissement. Les rôles système
          sont seedés et non éditables ; les rôles personnalisés sont
          composables librement (ajout / retrait de permissions).
        </p>
        <p className="text-xs text-ink-500">
          {roleCount} rôle{roleCount > 1 ? "s" : ""} disponibles. L'attribution
          à un utilisateur reste un acte à part — bouton « Rôles »
          sur la ligne de l'utilisateur.
        </p>
        <Link
          href="/identity/roles"
          className="inline-flex items-center gap-1.5 rounded-md border border-ink-200 bg-canvas px-3 py-1.5 text-label font-medium text-ink-900 hover:bg-canvas-subtle transition-colors"
        >
          Ouvrir la matrice rôles & permissions
          <ArrowRight className="h-3.5 w-3.5" />
        </Link>
      </CardContent>
    </Card>
  );
}

// ---- Per-user role assignment sheet ------------------------------------

function ManageRolesSheet({ user, onClose }: { user: User; onClose: () => void }) {
  const establishmentId = useEstablishmentId();
  const { data: rolesResp } = useRoleList();
  const assign = useAssignRole();
  const revoke = useRevokeRole();
  const allRoles = rolesResp?.data ?? [];
  // Bug réel corrigé (Chantier 26) : `GET establishment/users` renvoie
  // l'historique complet des rattachements (actifs ET révoqués,
  // `is_active` porté précisément pour les distinguer) — jamais
  // filtré ici. Un rôle révoqué restait donc affiché comme « attribué »
  // indéfiniment, ET bloquait toute ré-attribution du même rôle (le
  // calcul de `grantable` ci-dessous l'excluait à tort de la liste des
  // rôles disponibles).
  const bindings = (user.roles ?? []).filter((b) => b.is_active);

  const [selectedRoleId, setSelectedRoleId] = React.useState<string>("");
  const [permissionsFor, setPermissionsFor] = React.useState<UserRoleBinding | null>(null);

  const assignedRoleIds = new Set(bindings.map((b) => b.role_id));

  const grantable = allRoles.filter((r) => !assignedRoleIds.has(r.id));

  const handleAssign = () => {
    if (!selectedRoleId || !establishmentId) return;
    // Bug réel corrigé (SA-É13/Chantier 26) : cet appel envoyait
    // `establishment_id: ""` — `AssignRoleRequest` exige un UUID
    // valide, donc CHAQUE attribution de rôle échouait en 422,
    // silencieusement pour l'utilisateur (le bouton semblait
    // fonctionner). `useEstablishmentId()` porte l'établissement
    // réellement actif — c'est lui qui fait foi ici, jamais une
    // valeur reconstruite côté client.
    assign.mutate(
      {
        userId: user.id as UUID,
        input: {
          user_id: user.id as UUID,
          role_id: selectedRoleId as UUID,
          establishment_id: establishmentId as UUID,
        },
      },
      {
        onSuccess: () => setSelectedRoleId(""),
      },
    );
  };

  if (permissionsFor) {
    return (
      <Modal
        size="lg"
        open
        onClose={onClose}
        title={`Permissions — ${permissionsFor.role_name ?? "rôle"}`}
        description={`Retirer une permission ne concerne que ${user.name} — le rôle reste inchangé pour les autres personnes qui le portent.`}
      >
        <div className="flex flex-col gap-4 px-6 pb-8 pt-2">
          <Button
            variant="ghost"
            size="sm"
            className="w-fit"
            onClick={() => setPermissionsFor(null)}
          >
            ← Retour aux rôles
          </Button>
          <RolePermissionOverridesPanel user={user} binding={permissionsFor} />
        </div>
      </Modal>
    );
  }

  return (
    <Modal size="lg" open onClose={onClose} title={`Rôles — ${user.name}`}>
      <div className="flex flex-col gap-6 px-6 pb-8 pt-6">
        <section>
          <h3 className="mb-3 text-xs font-medium uppercase tracking-wider text-ink-500">
            Rôles attribués
          </h3>
          {bindings.length === 0 && (
            <p className="text-sm italic text-ink-400">
              Aucun rôle attribué actuellement.
            </p>
          )}
          {bindings.length > 0 && (
            <ul className="space-y-2">
              {bindings.map((b) => (
                <li
                  key={b.id}
                  className="flex items-center justify-between rounded-md border border-ink-100 px-4 py-3 text-sm"
                >
                  <div className="min-w-0">
                    <p className="font-medium text-ink-900">
                      {b.role_name ?? "Rôle inconnu"}
                    </p>
                    <p className="mt-0.5 text-xs text-ink-500">
                      {b.role_name && b.role_name !== "Rôle inconnu"
                        ? b.role_name
                        : "Rôle"}
                      {b.establishment_id && (
                        <> · {b.establishment_id ? "autre établissement" : "portée groupe"}</>
                      )}
                      {b.expires_at && (
                        <> · expire {new Date(b.expires_at).toLocaleDateString("fr-FR")}</>
                      )}
                    </p>
                  </div>
                  <div className="flex shrink-0 items-center gap-1">
                    <Button
                      variant="ghost"
                      size="sm"
                      leftIcon={<Lock className="h-3 w-3" />}
                      onClick={() => setPermissionsFor(b)}
                    >
                      Permissions
                    </Button>
                    <Button
                      variant="ghost"
                      size="sm"
                      leftIcon={<Trash2 className="h-3 w-3" />}
                      onClick={() =>
                        revoke.mutate({ userId: user.id as UUID, userRoleId: b.id })
                      }
                      isLoading={revoke.isPending}
                    >
                      Retirer
                    </Button>
                  </div>
                </li>
              ))}
            </ul>
          )}
        </section>

        <hr className="border-ink-100" />

        <section>
          <h3 className="mb-3 text-xs font-medium uppercase tracking-wider text-ink-500">
            Attribuer un nouveau rôle
          </h3>
          {grantable.length === 0 && (
            <p className="text-sm italic text-ink-400">
              Tous les rôles du catalogue sont déjà attribués.
            </p>
          )}
          {grantable.length > 0 && (
            <form
              onSubmit={(e) => {
                e.preventDefault();
                handleAssign();
              }}
              className="flex items-end gap-3"
            >
              <Field label="Rôle" required className="flex-1">
                <Select
                  value={selectedRoleId}
                  onChange={(e) => setSelectedRoleId(e.target.value)}
                >
                  <option value="">— Sélectionner —</option>
                  {grantable.map((r) => (
                    <option key={r.id} value={r.id}>
                      {r.name}
                    </option>
                  ))}
                </Select>
              </Field>
              <Button
                type="submit"
                variant="primary"
                isLoading={assign.isPending}
                disabled={!selectedRoleId || !establishmentId}
              >
                Attribuer
              </Button>
            </form>
          )}
        </section>
      </div>
    </Modal>
  );
}

/**
 * D-021 §3 — retrait de permission par utilisateur (ADR-0032).
 *
 * Chantier 10 (23 août 2026) — M32-13 exige qu'un intervenant
 * comptable externe dispose d'un accès en consultation et en export,
 * sans droit d'écriture. Le rôle Comptable porte des droits
 * d'écriture par défaut (règlement, émission de facture, clôture de
 * folio, relance de créance, passage d'écriture) : ce sont ces
 * permissions précises qu'on retire ICI, pour CETTE personne
 * seulement — le rôle catalogue reste inchangé pour tout le monde
 * d'autre (D-021 §3 : on affine par retrait, jamais par ajout, et
 * jamais en éditant le rôle lui-même).
 *
 * Rendu à l'intérieur du Modal de `ManageRolesSheet` (pas son propre
 * Modal) : deux `<Modal>` ouverts simultanément se chevauchent, le
 * composant `Sheet`/`Modal` n'empile pas leurs `z-50` — constaté par
 * exécution réelle (clic bloqué, « subtree intercepts pointer
 * events »).
 */
function RolePermissionOverridesPanel({
  user,
  binding,
}: {
  user: User;
  binding: UserRoleBinding;
}) {
  const { data: rolePermissions, isLoading, error } = useRolePermissionsFor(
    binding.role_id as UUID,
  );
  const { data: overrides } = usePermissionOverrides(user.id as UUID);
  const grant = useGrantPermissionOverride();
  const revoke = useRevokePermissionOverride();
  const [pendingRemoval, setPendingRemoval] = React.useState<
    { slug: string; name: string } | null
  >(null);

  const overridesForThisBinding = (overrides ?? []).filter(
    (o) => o.user_role_id === binding.id && !o.revoked_at,
  );
  const removedSlugs = new Set(
    overridesForThisBinding.map((o) => o.permission?.slug).filter(Boolean),
  );

  return (
    <>
      <div className="flex flex-col gap-2">
        {isLoading && <PageSpinner label="Chargement des permissions…" />}
        {error && (
          <PageError kind="load" description={friendlyApiMessage(error, "le chargement des permissions")} />
        )}
        {!isLoading && !error && (rolePermissions ?? []).length === 0 && (
          <p className="text-sm italic text-ink-400">Ce rôle ne porte aucune permission.</p>
        )}
        {(rolePermissions ?? []).map((p) => {
          const isRemoved = removedSlugs.has(p.slug);
          const override = overridesForThisBinding.find((o) => o.permission?.slug === p.slug);
          return (
            <div
              key={p.id}
              className="flex items-center justify-between gap-4 rounded-md border border-ink-100 px-4 py-2.5 text-sm"
            >
              <div className="min-w-0">
                <p className={isRemoved ? "text-ink-400 line-through" : "text-ink-900"}>
                  {p.name}
                </p>
                <p className="text-xs text-ink-400">{p.group}</p>
              </div>
              {isRemoved ? (
                <Button
                  variant="ghost"
                  size="sm"
                  leftIcon={<Unlock className="h-3 w-3" />}
                  isLoading={revoke.isPending}
                  onClick={() =>
                    override &&
                    revoke.mutate({ userId: user.id as UUID, overrideId: override.id as UUID })
                  }
                >
                  Restaurer
                </Button>
              ) : (
                <Button
                  variant="ghost"
                  size="sm"
                  leftIcon={<Lock className="h-3 w-3" />}
                  onClick={() => setPendingRemoval({ slug: p.slug, name: p.name })}
                >
                  Retirer
                </Button>
              )}
            </div>
          );
        })}
      </div>

      <ConfirmDialog
        open={!!pendingRemoval}
        title={`Retirer « ${pendingRemoval?.name} » ?`}
        description={`${user.name} n'aura plus cette permission, même si son rôle « ${binding.role_name ?? ""} » la porte normalement. Réversible à tout moment.`}
        confirmLabel="Retirer la permission"
        variant="destructive"
        loading={grant.isPending}
        onConfirm={() => {
          if (pendingRemoval) {
            grant.mutate({
              userId: user.id as UUID,
              userRoleId: binding.id as UUID,
              permissionSlug: pendingRemoval.slug,
            });
          }
          setPendingRemoval(null);
        }}
        onClose={() => setPendingRemoval(null)}
      />
    </>
  );
}

// ---- Invitations tab --------------------------------------------------
//
// Onboarding flow: admin invites a user by email; the recipient
// receives a link, signs in via `/auth/invitations/accept`, and gets
// a role binding created on the establishment.

function InvitationsTab() {
  const establishmentId = useEstablishmentId();
  const { data: rolesResp } = useRoleList();
  const [status, setStatus] = React.useState<"pending" | "revoked" | "all">("pending");
  const [openInvite, setOpenInvite] = React.useState(false);
  const { data, isLoading, error } = useInvitationList();
  const del = useRevokeInvitation();

  const items = React.useMemo(() => {
    const all = data?.data ?? [];
    if (status === "all") return all;
    if (status === "pending") return all.filter((i) => i.is_pending);
    if (status === "revoked") return all.filter((i) => i.is_revoked);
    return all;
  }, [data?.data, status]);

  // Catalogue + personnalisés (forks compris) de l'établissement
  // courant — tous assignables à une invitation.
  const assignableRoles = rolesResp?.data ?? [];

  return (
    <>
      <Card>
        <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
          <div className="flex items-center gap-3">
            <Select
              value={status}
              onChange={(e) => setStatus(e.target.value as typeof status)}
              className="sm:w-48"
            >
              <option value="pending">En attente</option>
              <option value="revoked">Révoquées</option>
              <option value="all">Toutes</option>
            </Select>
            <p className="text-xs text-ink-500">
              <Clock className="mr-1 inline h-3.5 w-3.5" />
              Établissement actif :{" "}
              {establishmentId ? (
                <span>Établissement courant</span>
              ) : (
                <em className="text-ruby-600">aucun</em>
              )}
            </p>
          </div>
          <Button
            variant="gold"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => setOpenInvite(true)}
            disabled={!establishmentId}
          >
            Nouvelle invitation
          </Button>
        </CardContent>
      </Card>

      <p className="text-xs text-ink-500">
        <span className="font-mono tabular-nums text-ink-900">{items.length}</span> invitation{items.length > 1 ? "s" : ""}
      </p>

      {isLoading && <PageSpinner label="Chargement des invitations…" />}
      {error && (
        <PageError kind="load" description={friendlyApiMessage(error)} />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          icon={<Mail className="h-6 w-6" />}
          title="Aucune invitation"
          description={
            status === "pending"
              ? "Aucune invitation en attente."
              : "Aucune invitation dans ce filtre."
          }
        />
      )}
      {!isLoading && items.length > 0 && (
        <Card>
          <table className="w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Email
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Rôle
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  État
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Expiration
                </th>
                <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {items.map((inv) => (
                <tr key={inv.id}>
                  <td className="px-6 py-4">
                    <p className="font-medium text-ink-900">
                      {inv.name ?? inv.email}
                    </p>
                    {inv.name && (
                      <p className="font-mono text-xs text-ink-500">{inv.email}</p>
                    )}
                  </td>
                  <td className="px-6 py-4 text-sm text-ink-700">
                    {inv.role_name ?? inv.role_slug ?? "—"}
                  </td>
                  <td className="px-6 py-4">
                    <InvitationStatusBadge inv={inv} />
                  </td>
                  <td className="px-6 py-4 text-xs text-ink-500">
                    {inv.expires_at
                      ? new Date(inv.expires_at).toLocaleString("fr-FR")
                      : "—"}
                  </td>
                  <td className="px-6 py-4">
                    <div className="flex items-center justify-end gap-2">
                      {inv.is_pending && (
                        <Button
                          variant="ghost"
                          size="sm"
                          leftIcon={<Trash2 className="h-3 w-3" />}
                          onClick={() => {
                            const reason = window.prompt("Raison de la révocation (optionnel) :");
                            if (reason === null) return;
                            del.mutate({
                              id: inv.id,
                              reason: reason.trim() || undefined,
                            });
                          }}
                          isLoading={del.isPending}
                        >
                          Révoquer
                        </Button>
                      )}
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </Card>
      )}

      <InviteUserDrawer
        open={openInvite}
        establishmentId={establishmentId as UUID | null}
        roles={assignableRoles}
        onClose={() => setOpenInvite(false)}
      />
    </>
  );
}

function InvitationStatusBadge({ inv }: { inv: Invitation }) {
  if (inv.is_revoked) return <Badge variant="muted">Révoquée</Badge>;
  if (inv.is_accepted) return <Badge variant="info">Acceptée</Badge>;
  if (inv.is_expired) return <Badge variant="warning">Expirée</Badge>;
  return <Badge variant="success">En attente</Badge>;
}

// ---- Send invitation drawer (factory) ---------------------------------

function InviteUserDrawer({
  open,
  establishmentId,
  roles,
  onClose,
}: {
  open: boolean;
  establishmentId: UUID | null;
  roles: Role[];
  onClose: () => void;
}) {
  const create = useCreateInvitation();
  const [email, setEmail] = React.useState("");
  const [name, setName] = React.useState("");
  const [roleId, setRoleId] = React.useState<string>("");
  const [locale, setLocale] = React.useState("fr");
  const [ttlHours, setTtlHours] = React.useState<string>("72");
  const [errors, setErrors] = React.useState<Record<string, string>>({});

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    const local: Record<string, string> = {};
    if (!email.trim() || !email.includes("@")) local.email = "Email invalide.";
    if (!roleId) local.role_id = "Sélectionnez un rôle.";
    if (!establishmentId) {
      local.establishment = "Aucun établissement actif.";
    }
    const ttl = Number(ttlHours);
    if (Number.isNaN(ttl) || ttl < 1 || ttl > 168) {
      local.ttl_hours = "TTL doit être entre 1 et 168 heures (7 jours).";
    }
    setErrors(local);
    if (Object.keys(local).length > 0) return;
    create.mutate(
      {
        email: email.trim(),
        name: name.trim() || null,
        establishment_id: establishmentId as UUID,
        role_id: roleId as UUID,
        locale,
        ttl_hours: ttl,
      },
      {
        onSuccess: () => {
          setEmail("");
          setName("");
          setRoleId("");
          setErrors({});
          onClose();
        },
      },
    );
  };

  if (!open) return null;

  return (
    <Modal size="lg" open onClose={onClose} title="Inviter un utilisateur">
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <Field label="Email" required error={errors.email}>
          <Input
            type="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder="camille@example.com"
            invalid={!!errors.email}
            required
          />
        </Field>
        <Field label="Nom (optionnel)" hint="Pré-rempli côté destinataire si renseigné.">
          <Input
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="Camille Durand"
          />
        </Field>
        <Field label="Rôle attribué" required error={errors.role_id}>
          <Select
            value={roleId}
            onChange={(e) => setRoleId(e.target.value)}
            invalid={!!errors.role_id}
          >
            <option value="">— Sélectionner —</option>
            {roles.map((r) => (
              <option key={r.id} value={r.id}>
                {r.name}
              </option>
            ))}
          </Select>
        </Field>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Langue de l'invitation" required>
            <Select value={locale} onChange={(e) => setLocale(e.target.value)}>
              <option value="fr">Français</option>
              <option value="en">English</option>
              <option value="es">Español</option>
              <option value="de">Deutsch</option>
              <option value="it">Italiano</option>
              <option value="pt">Português</option>
            </Select>
          </Field>
          <Field label="Validité (heures)" required error={errors.ttl_hours}>
            <Input
              type="number"
              min={1}
              max={168}
              value={ttlHours}
              onChange={(e) => setTtlHours(e.target.value)}
              invalid={!!errors.ttl_hours}
            />
          </Field>
        </div>
        {!establishmentId && (
          <p className="rounded-md border border-ruby-200 bg-ruby-50/40 p-3 text-xs text-ruby-700">
            ⚠ Aucun établissement actif dans la session. La
            création d'invitation requiert un establishment_id.
          </p>
        )}
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button
            type="submit"
            variant="primary"
            leftIcon={<Send className="h-4 w-4" />}
            isLoading={create.isPending}
            disabled={!establishmentId}
          >
            Envoyer l'invitation
          </Button>
        </div>
      </form>
    </Modal>
  );
}
