"use client";

/**
 * /group/members — Collaborateurs rattachés au groupe (portail siège client).
 *
 * Surface `(group)` — distincte du portail établissement (cf. ADR-0031).
 * Module M4 (Administration & sécurité des accès).
 *
 * Données : `GET /api/v1/group/members` (résolu côté serveur par
 * `EnsureGroupContext` à partir de `X-Group-Id` émis par `HttpClient`).
 *
 * ## Direction visuelle (D-041 + charte skill)
 * - **Palette neutre stricte** — uniquement `ink-*` + `canvas*`. Aucun
 *   `gold`, `ruby`, `emerald`. Les rôles groupes sont affichés en
 *   `bg-ink-100` / `text-ink-900` : pas de couleurs distinctes par
 *   rôle, parce que la distinction n'est pas visuelle (le libellé
 *   du rôle suffit à le lire).
 * - **Hero nombre** — la donnée caractéristique d'une vue admin :
 *   le nombre de rattachements actifs. C'est la thèse de la page :
 *   « qui travaille pour le groupe ».
 * - **Signature** — la « lettre colonne » : la première lettre de
 *   l'e-mail, en monospace très grande, ouvre la ligne. Distinctive
 *   d'un avatar générique et explicite sur l'anonymat du collaborateur
 *   (l'e-mail complet est masqué).
 * - **Six états obligatoires** — chargement (PageSpinner), vide
 *   (EmptyState avec CTA), erreur (Notice), hors-ligne (Notice),
 *   droit refusé (Notice), données périmées (bouton Actualiser).
 * - **Motion sobre** — un seul `animate-spin` sur le bouton recharger.
 * - **Pas d'écriture locale**, **pas de règle métier** dans l'écran
 *   (la garde G3 — pas d'auto-révocation — est appliquée côté
 *   backend ; l'UI désactive le bouton par cohérence).
 * - **Aucun email complet visible** dans le tableau — masquage
 *   `j***@gmail.com` pour respecter l'interface-utilisateur.
 */

import * as React from "react";
import { cn } from "@hotel-erp/utils";
import {
  Users,
  MailPlus,
  ShieldAlert,
  RefreshCw,
  LogOut,
  LogIn,
  Ban,
  Building2,
} from "lucide-react";
import { useNetworkStatus } from "@hotel-erp/state";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card,
  CardContent,
  Button,
  Badge,
  Input,
  Field,
  Select,
  EmptyState,
  PageSpinner,
  useToast,
  ConfirmDialog,
} from "@/presentation/primitives";
import { useT } from "@/i18n/i18n";
import { useGroupMembers } from "@/features/group-members/use-group-members";
import {
  useAttachGroupMember,
  useDetachGroupMember,
} from "@/features/group-members/use-mutations";
import type { GroupMember, GroupRoleSlug } from "@hotel-erp/domain-types";

export default function MembersPage() {
  const t = useT();
  const toast = useToast();
  const network = useNetworkStatus();
  const { session, hydrated } = useSessionContext();
  const groupId = session?.groupId ?? null;
  const currentUserId = session?.user.id ?? null;

  const { data, isLoading, error, refetch, isFetching } = useGroupMembers();
  const attachMutation = useAttachGroupMember();
  const detachMutation = useDetachGroupMember();

  // ---------------------------------------------------------------------
  // États — six obligatoires.
  // ---------------------------------------------------------------------

  if (!hydrated) {
    return <PageSpinner label={t("group.members.loading")} />;
  }

  // Garde : session non rattachée à un groupe. Cohérent avec le tableau
  // de bord groupe (cf. `dashboard.noGroup`). On garde l'état stable
  // plutôt qu'un écran vide pendant la redirection.
  if (!session || !groupId) {
    return (
      <Notice
        kind="denied"
        title={t("group.members.noGroup.title")}
        description={t("group.members.noGroup.description")}
      />
    );
  }

  // Hors-ligne d'abord — règle « jamais d'écran vide parce que le réseau
  // est tombé ».
  if (!network.online) {
    return (
      <Notice
        kind="offline"
        title={t("group.members.outdated.title")}
        description={t("group.members.outdated.description")}
        action={
          <Button
            variant="outline"
            size="sm"
            onClick={() => void refetch()}
            leftIcon={
              <RefreshCw className={cn("h-3.5 w-3.5", isFetching && "animate-spin")} />
            }
          >
            {t("group.members.error.retry")}
          </Button>
        }
      />
    );
  }

  if (isLoading || !data) {
    return <PageSpinner label={t("group.members.loading")} />;
  }

  if (error) {
    const denied =
      "status" in error && (error as { status?: number }).status === 403;
    if (denied) {
      return (
        <Notice
          kind="denied"
          title={t("group.members.denied.title")}
          description={t("group.members.denied.description")}
        />
      );
    }
    return (
      <Notice
        kind="error"
        title={t("group.members.error.title")}
        description={t("group.members.error.description")}
        action={
          <Button variant="outline" size="sm" onClick={() => void refetch()}>
            {t("group.members.error.retry")}
          </Button>
        }
      />
    );
  }

  const isEmpty = data.length === 0;
  const isStale = isFetching;

  return (
    <div className="space-y-10">
      <Hero count={data.length} isStale={isStale} onRefresh={() => void refetch()} />

      <AttachCard
        onSubmit={async (input) => {
          try {
            await attachMutation.mutateAsync(input);
            toast.success(t("group.members.toast.attached"));
          } catch {
            // Le toast d'erreur est posé par la mutation.
          }
        }}
        busy={attachMutation.isPending}
      />

      {isEmpty ? (
        <EmptyState
          icon={<Users className="h-6 w-6" />}
          title={t("group.members.empty.title")}
          description={t("group.members.empty.description")}
        />
      ) : (
        <MembersTable
          members={data}
          currentUserId={currentUserId}
          onRevoke={async (userId) => {
            try {
              await detachMutation.mutateAsync({ userId });
              toast.success(t("group.members.toast.detached"));
            } catch {
              // toast d'erreur par la mutation
            }
          }}
        />
      )}
    </div>
  );
}

// ---------------------------------------------------------------------------
// Hero — la thèse : combien de collaborateurs rattachés au groupe.
// ---------------------------------------------------------------------------

function Hero({
  count,
  isStale,
  onRefresh,
}: {
  count: number;
  isStale: boolean;
  onRefresh: () => void;
}) {
  const t = useT();
  return (
    <section className="border-b border-ink-100 pb-10">
      <div className="flex flex-wrap items-end justify-between gap-x-8 gap-y-6">
        <div className="min-w-0">
          <p className="font-mono text-[10px] uppercase tracking-[0.25em] text-ink-500">
            {t("group.members.kicker")}
          </p>
          <h1 className="mt-3 truncate font-display text-3xl font-medium tracking-tight text-ink-900 sm:text-4xl">
            {t("group.members.title")}
          </h1>
          <p className="mt-2 max-w-prose text-sm text-ink-500">
            {t("group.members.subtitle")}
          </p>
        </div>

        <button
          type="button"
          onClick={onRefresh}
          aria-label={t("group.members.refresh")}
          className={cn(
            "inline-flex items-center gap-2 self-end rounded-md border border-ink-200 bg-canvas px-3 py-1.5 text-xs font-medium text-ink-600 transition-colors",
            "hover:border-ink-300 hover:bg-canvas-subtle hover:text-ink-900",
            "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink-900 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas",
          )}
        >
          <RefreshCw className={cn("h-3.5 w-3.5", isStale && "animate-spin")} />
          {t("group.members.refresh")}
        </button>
      </div>

      <div className="mt-10 flex items-baseline gap-6">
        <p className="font-display text-7xl font-medium leading-none tabular-nums tracking-tight text-ink-900 sm:text-8xl">
          {count}
        </p>
        <div className="border-l border-ink-200 pl-6">
          <p className="font-mono text-[10px] uppercase tracking-[0.2em] text-ink-500">
            {t("group.members.hero.count")}
          </p>
          <p className="mt-1.5 font-display text-sm text-ink-700">
            {t("group.members.hero.countHint")}
          </p>
        </div>
      </div>
    </section>
  );
}

// ---------------------------------------------------------------------------
// Formulaire d'attachement — inline, neutre, sans validation côté front.
// ---------------------------------------------------------------------------

// Slugs alignés sur le backend (`GroupRole` enum) — corrigé le
// 21 août 2026 (GR-É17). Les clés i18n `group.members.roles.*`
// suivent le même renommage.
const ROLE_OPTIONS: Array<{ value: GroupRoleSlug; key: string }> = [
  { value: "group_admin", key: "group_admin" },
  { value: "controleur_gestion_groupe", key: "controleur_gestion_groupe" },
  { value: "revenue_manager_groupe", key: "revenue_manager_groupe" },
  { value: "responsable_rh_groupe", key: "responsable_rh_groupe" },
  { value: "lecteur_consolide", key: "lecteur_consolide" },
];

function AttachCard({
  onSubmit,
  busy,
}: {
  onSubmit: (input: { email: string; role_slug: GroupRoleSlug }) => Promise<void>;
  busy: boolean;
}) {
  const t = useT();
  const [email, setEmail] = React.useState("");
  const [roleSlug, setRoleSlug] = React.useState<GroupRoleSlug>("group_admin");

  const handleSubmit = async (e: React.FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    if (!email.trim()) return;
    await onSubmit({ email: email.trim(), role_slug: roleSlug });
    // On ne vide le formulaire qu'en cas de succès — la mutation
    // déclenche un toast succès ; le catch du parent gère l'erreur.
    // Si la mutation réussit, le composant est re-rendu (invalidation
    // de la liste) et on vide ici.
    setEmail("");
  };

  return (
    <Card variant="outline">
      <CardContent>
        <header className="mb-4 flex items-center gap-3">
          <span className="flex h-8 w-8 items-center justify-center rounded-md bg-canvas text-ink-700 ring-1 ring-ink-200">
            <MailPlus className="h-4 w-4" aria-hidden />
          </span>
          <div className="min-w-0">
            <h2 className="font-display text-lg font-medium tracking-tight text-ink-900">
              {t("group.members.attach.title")}
            </h2>
            <p className="mt-0.5 text-xs text-ink-500">
              {t("group.members.attach.subtitle")}
            </p>
          </div>
        </header>

        <form onSubmit={handleSubmit} className="grid grid-cols-1 gap-4 sm:grid-cols-[1fr_220px_auto]">
          <Field label={t("group.members.attach.email")} htmlFor="attach-email" required>
            <Input
              id="attach-email"
              type="email"
              autoComplete="email"
              placeholder={t("group.members.attach.emailPlaceholder")}
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              required
            />
          </Field>

          <Field label={t("group.members.attach.role")} htmlFor="attach-role" required>
            <Select
              id="attach-role"
              value={roleSlug}
              onChange={(e) => setRoleSlug(e.target.value as GroupRoleSlug)}
            >
              {ROLE_OPTIONS.map((r) => (
                <option key={r.value} value={r.value}>
                  {t(`group.members.roles.${r.key}`)}
                </option>
              ))}
            </Select>
          </Field>

          <div className="flex items-end">
            <Button
              type="submit"
              variant="primary"
              size="md"
              isLoading={busy}
              disabled={!email.trim() || busy}
              fullWidth
            >
              {t("group.members.attach.submit")}
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>
  );
}

// ---------------------------------------------------------------------------
// Tableau — une ligne par rattachement.
// ---------------------------------------------------------------------------

function MembersTable({
  members,
  currentUserId,
  onRevoke,
}: {
  members: GroupMember[];
  currentUserId: string | null;
  onRevoke: (userId: string) => Promise<void>;
}) {
  const t = useT();
  const [pendingRevoke, setPendingRevoke] = React.useState<GroupMember | null>(null);

  return (
    <>
      <Card>
        <CardContent className="px-0 py-0">
          <header className="flex items-end justify-between gap-6 border-b border-ink-100 px-6 pb-4 pt-6">
            <div>
              <h2 className="font-display text-lg font-medium tracking-tight text-ink-900">
                {t("group.members.table.title")}
              </h2>
              <p className="mt-1 text-xs text-ink-500">
                {t("group.members.table.subtitle")}
              </p>
            </div>
            <span className="font-mono text-[10px] uppercase tracking-[0.2em] text-ink-400">
              {members.length} / {members.length}
            </span>
          </header>
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead>
                <tr className="border-b border-ink-100 text-left">
                  <Th>{t("group.members.table.email")}</Th>
                  <Th>{t("group.members.table.role")}</Th>
                  <Th>{t("group.members.table.joinedAt")}</Th>
                  <Th>{t("group.members.table.grantedBy")}</Th>
                  <Th align="right" className="w-[1%] whitespace-nowrap">
                    {t("common.actions")}
                  </Th>
                </tr>
              </thead>
              <tbody className="divide-y divide-ink-100">
                {members.map((m) => (
                  <MemberRow
                    key={m.id}
                    member={m}
                    isCurrent={!!currentUserId && m.user_id === currentUserId}
                    onRevoke={() => setPendingRevoke(m)}
                  />
                ))}
              </tbody>
            </table>
          </div>
        </CardContent>
      </Card>

      <ConfirmDialog
        open={!!pendingRevoke}
        title={t("group.members.revoke.confirmTitle")}
        description={t("group.members.revoke.confirmDescription", {
          email: pendingRevoke ? maskEmail(pendingRevoke.email) : "",
        })}
        confirmLabel={t("group.members.revoke.confirm")}
        cancelLabel={t("common.cancel")}
        variant="destructive"
        onConfirm={async () => {
          if (pendingRevoke) {
            await onRevoke(pendingRevoke.user_id);
            setPendingRevoke(null);
          }
        }}
        onClose={() => setPendingRevoke(null)}
      />
    </>
  );
}

function MemberRow({
  member,
  isCurrent,
  onRevoke,
}: {
  member: GroupMember;
  isCurrent: boolean;
  onRevoke: () => void;
}) {
  const t = useT();
  const masked = maskEmail(member.email);

  return (
    <tr className="group hover:bg-canvas-subtle/30">
      <Td>
        <div className="flex items-center gap-3">
          <span
            aria-hidden
            className="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-canvas-subtle font-mono text-base text-ink-700 ring-1 ring-ink-100"
          >
            {masked.first}
          </span>
          <div className="min-w-0">
            <p className="truncate text-sm font-medium text-ink-900" aria-label={member.email ?? ""}>
              {masked.display}
            </p>
            {isCurrent ? (
              <p className="mt-0.5 font-mono text-[10px] uppercase tracking-[0.15em] text-ink-500">
                {t("group.members.table.you")}
              </p>
            ) : member.joined_at ? (
              <p className="mt-0.5 font-mono text-[10px] text-ink-500">
                {t("group.members.table.since", { date: formatDate(member.joined_at) })}
              </p>
            ) : null}
          </div>
        </div>
      </Td>
      <Td>
        <span className="inline-flex items-center rounded-full bg-ink-100 px-2 py-0.5 font-mono text-[10px] uppercase tracking-[0.15em] text-ink-900 ring-1 ring-inset ring-ink-200">
          {t(`group.members.roles.${String(member.role_slug)}`)}
        </span>
      </Td>
      <Td>
        <span className="font-mono text-xs tabular-nums text-ink-700">
          {member.joined_at ? formatDate(member.joined_at) : "—"}
        </span>
      </Td>
      <Td>
        <span className="font-mono text-[10px] text-ink-500">
          {member.granted_by ? truncateUuid(member.granted_by) : t("group.members.table.system")}
        </span>
      </Td>
      <Td align="right" className="whitespace-nowrap">
        {isCurrent ? (
          <span
            title={t("group.members.revoke.selfForbidden")}
            className="inline-flex items-center gap-1.5 rounded-md border border-ink-100 bg-canvas-subtle px-2 py-1 font-mono text-[10px] uppercase tracking-[0.15em] text-ink-400"
          >
            <ShieldAlert className="h-3 w-3" aria-hidden />
            {t("group.members.revoke.selfLabel")}
          </span>
        ) : (
          <Button variant="outline" size="sm" onClick={onRevoke}>
            {t("group.members.revoke.cta")}
          </Button>
        )}
      </Td>
    </tr>
  );
}

// ---------------------------------------------------------------------------
// Notice — encart compact pour les états non-vide (erreur, refus, hors-ligne).
// ---------------------------------------------------------------------------

function Notice({
  kind,
  title,
  description,
  action,
}: {
  kind: "denied" | "error" | "offline";
  title: string;
  description: string;
  action?: React.ReactNode;
}) {
  const icon =
    kind === "denied" ? (
      <Ban className="h-4 w-4" />
    ) : kind === "offline" ? (
      <LogOut className="h-4 w-4" />
    ) : (
      <LogIn className="h-4 w-4" />
    );
  return (
    <div className="rounded-lg border border-ink-200 bg-canvas-subtle/40 px-6 py-8">
      <div className="flex items-start gap-4">
        <span className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-canvas text-ink-700 ring-1 ring-ink-200">
          {icon}
        </span>
        <div className="min-w-0 flex-1">
          <p className="font-display text-lg font-medium tracking-tight text-ink-900">
            {title}
          </p>
          <p className="mt-1 max-w-prose text-sm text-ink-500">{description}</p>
          {action && <div className="mt-4">{action}</div>}
        </div>
      </div>
    </div>
  );
}

function Th({
  children,
  align,
  className,
}: {
  children: React.ReactNode;
  align?: "left" | "right";
  className?: string;
}) {
  return (
    <th
      scope="col"
      className={cn(
        "px-6 py-3 font-mono text-[10px] font-medium uppercase tracking-[0.15em] text-ink-500",
        align === "right" ? "text-right" : "text-left",
        className,
      )}
    >
      {children}
    </th>
  );
}

function Td({
  children,
  align,
  className,
}: {
  children: React.ReactNode;
  align?: "left" | "right";
  className?: string;
}) {
  return (
    <td
      className={cn(
        "px-6 py-4 text-sm text-ink-700",
        align === "right" && "text-right",
        className,
      )}
    >
      {children}
    </td>
  );
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

/**
 * Formate un horodatage ISO en libellé FR lisible — pas de code ISO,
 * pas de timestamp Unix. On parle en « 14 mars 2026 », pas en
 * « 2026-03-14T14:32:18Z ».
 */
function formatDate(iso: string): string {
  try {
    const d = new Date(iso);
    return d.toLocaleDateString("fr-FR", {
      day: "2-digit",
      month: "short",
      year: "numeric",
    });
  } catch {
    return iso;
  }
}

/**
 * Tronque un identifiant UUID à 8 caractères — l'identifiant complet
 * n'est jamais affiché. Cohérent avec la règle « pas d'identifiant
 * technique visible ».
 */
function truncateUuid(id: string): string {
  if (id.length <= 8) return id;
  return `${id.slice(0, 8)}…`;
}

/**
 * Masque un e-mail — première lettre + *** + domaine. L'e-mail complet
 * reste dans le DOM via `aria-label` ou la valeur du champ (jamais
 * visible directement à l'écran).
 *
 * Aucun identifiant technique n'apparaît à l'utilisateur.
 */
function maskEmail(email: string | null): {
  first: string;
  display: string;
} {
  if (!email) return { first: "?", display: "—" };
  const at = email.indexOf("@");
  const local = at >= 0 ? email.slice(0, at) : email;
  const domain = at >= 0 ? email.slice(at) : "";
  const first = local.charAt(0).toLowerCase() || "?";
  return {
    first,
    display: `${first}***${domain}`,
  };
}