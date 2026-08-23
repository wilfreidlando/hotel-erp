"use client";

/**
 * /group/directors — désignation et révocation des directeurs
 * d'établissement (GR-4bis, D-020).
 *
 * Surface `(group)` — distincte du portail établissement (cf.
 * ADR-0031). Backend déjà prêt avant cet écran :
 * `POST /group/establishments/{id}/designate-director`
 * (`GroupDirectorController::designate`), protégé par
 * `group.establishment.designate_director`. Aucun écran ne le
 * consommait (audit du 20 août 2026, GR-É10) — livré le 21 août 2026.
 *
 * ## Ce que cet écran NE fait PAS (I-GR4, rappel explicite reçu le
 * 21 août 2026)
 * Aucune configuration métier d'établissement — pas de taxes, pas de
 * politiques, pas de tarifs, pas de structure physique, pas de rôles
 * internes. Uniquement l'identité de l'établissement (nom) et l'acte
 * administratif de désignation/révocation d'un directeur.
 *
 * ## Directeur actuel et révocation — fermés (Chantier 7, 23 août
 * 2026, GR-É14bis)
 * `GET /group/directors` (nouveau) joint utilisateur + établissement
 * en une seule requête serveur — la colonne « Directeur actuel »
 * affiche désormais le vrai nom, sans réintroduire le N+1 refusé le
 * 21 août 2026. `POST /group/directors/{userRoleId}/revoke`
 * (nouveau, symétrique à `designate`) ferme la révocation manquante.
 *
 * ## Six états obligatoires
 * chargement (PageSpinner), vide motivé (EmptyState), erreur (Notice
 * + retry), hors-ligne (Notice + retry), droit refusé (Notice denied),
 * données périmées (bouton Actualiser + spinner).
 */

import * as React from "react";
import { cn } from "@hotel-erp/utils";
import { UserCog, RefreshCw, Ban, LogOut, LogIn, Building2, UserX } from "lucide-react";
import { useNetworkStatus } from "@hotel-erp/state";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card,
  CardContent,
  Button,
  Badge,
  Input,
  Field,
  EmptyState,
  PageSpinner,
  Modal,
  ConfirmDialog,
} from "@/presentation/primitives";
import { useT } from "@/i18n/i18n";
import { useGroupEstablishments } from "@/features/group-establishments/use-group-establishments";
import { useGroupDirectors } from "@/features/group-directors/use-directors";
import { useDesignateDirector, useRevokeDirector } from "@/features/group-directors/use-mutations";
import type { GroupEstablishment, DirectorListItem } from "@hotel-erp/domain-types";

export function DirectorsPage() {
  const t = useT();
  const network = useNetworkStatus();
  const { session, hydrated } = useSessionContext();
  const { data, isLoading, error, refetch, isFetching } = useGroupEstablishments();
  const directorsQuery = useGroupDirectors();
  const [target, setTarget] = React.useState<GroupEstablishment | null>(null);
  const [revokeTarget, setRevokeTarget] = React.useState<{ director: DirectorListItem; establishmentName: string } | null>(null);
  const [revokeReason, setRevokeReason] = React.useState("");
  const designateMut = useDesignateDirector();
  const revokeMut = useRevokeDirector();

  const directorsByEstablishment = React.useMemo(() => {
    const map = new Map<string, DirectorListItem>();
    for (const d of directorsQuery.data ?? []) {
      map.set(d.establishment_id, d);
    }
    return map;
  }, [directorsQuery.data]);

  if (!hydrated) {
    return <PageSpinner label={t("group.directors.loading")} />;
  }

  if (!session || !session.groupId) {
    return (
      <Notice
        kind="denied"
        title={t("group.directors.noGroup.title")}
        description={t("group.directors.noGroup.description")}
      />
    );
  }

  if (!network.online) {
    return (
      <Notice
        kind="offline"
        title={t("group.directors.offline.title")}
        description={t("group.directors.offline.description")}
        action={
          <Button
            variant="outline"
            size="sm"
            onClick={() => void refetch()}
            leftIcon={<RefreshCw className="h-3.5 w-3.5" />}
          >
            {t("group.directors.offline.retry")}
          </Button>
        }
      />
    );
  }

  if (isLoading || !data) {
    return <PageSpinner label={t("group.directors.loading")} />;
  }

  if (error) {
    const denied =
      "status" in error && (error as { status?: number }).status === 403;
    if (denied) {
      return (
        <Notice
          kind="denied"
          title={t("group.directors.denied.title")}
          description={t("group.directors.denied.description")}
        />
      );
    }
    return (
      <Notice
        kind="error"
        title={t("group.directors.error.title")}
        description={t("group.directors.error.description")}
        action={
          <Button variant="outline" size="sm" onClick={() => void refetch()}>
            {t("group.directors.error.retry")}
          </Button>
        }
      />
    );
  }

  const isStale = isFetching;

  return (
    <div className="space-y-10">
      <section className="border-b border-ink-100 pb-8">
        <div className="flex flex-wrap items-end justify-between gap-x-8 gap-y-6">
          <div className="min-w-0">
            <p className="font-mono text-[10px] uppercase tracking-[0.25em] text-ink-500">
              {t("group.directors.kicker")}
            </p>
            <h1 className="mt-3 truncate font-display text-3xl font-medium tracking-tight text-ink-900 sm:text-4xl">
              {t("group.directors.title")}
            </h1>
            <p className="mt-2 max-w-2xl text-sm text-ink-500">
              {t("group.directors.subtitle")}
            </p>
          </div>
          <button
            type="button"
            onClick={() => void refetch()}
            aria-label={t("group.directors.refresh")}
            className={cn(
              "inline-flex items-center gap-2 rounded-md border border-ink-200 bg-canvas px-3 py-1.5 text-xs font-medium text-ink-600 transition-colors",
              "hover:border-ink-300 hover:bg-canvas-subtle hover:text-ink-900",
              "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink-900 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas",
            )}
          >
            <RefreshCw className={cn("h-3.5 w-3.5", isStale && "animate-spin")} />
            {t("group.directors.refresh")}
          </button>
        </div>
      </section>

      {data.length === 0 ? (
        <EmptyState
          icon={<UserCog className="h-6 w-6" />}
          title={t("group.directors.empty.title")}
          description={t("group.directors.empty.description")}
        />
      ) : (
        <Card>
          <CardContent className="px-0 py-0">
            <div className="overflow-x-auto">
              <table className="w-full">
                <thead>
                  <tr className="border-b border-ink-100 text-left">
                    <Th>{t("group.directors.table.establishment")}</Th>
                    <Th>{t("group.directors.table.status")}</Th>
                    <Th>{t("group.directors.table.currentDirector")}</Th>
                    <Th align="right" className="w-[1%] whitespace-nowrap">
                      {t("common.actions")}
                    </Th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-ink-100">
                  {data.map((est) => {
                    const director = directorsByEstablishment.get(est.id);
                    return (
                      <tr key={est.id} className="group hover:bg-canvas-subtle/30">
                        <Td>
                          <div className="flex items-center gap-3">
                            <span
                              aria-hidden
                              className="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-canvas-subtle text-ink-500 ring-1 ring-ink-200"
                            >
                              <Building2 className="h-4 w-4" />
                            </span>
                            <span className="font-medium text-ink-900">{est.name}</span>
                          </div>
                        </Td>
                        <Td>
                          <Badge variant={est.status === "active" ? "neutral" : "muted"}>
                            {t(`group.establishments.status.${est.status}`)}
                          </Badge>
                        </Td>
                        <Td>
                          {directorsQuery.isLoading ? (
                            <span className="text-sm text-ink-400">…</span>
                          ) : director ? (
                            <div className="min-w-0">
                              <p className="truncate text-sm font-medium text-ink-900">{director.user.name}</p>
                              <p className="truncate text-xs text-ink-500">{director.user.email}</p>
                            </div>
                          ) : (
                            <span className="text-sm text-ink-400">
                              {t("group.directors.table.notSet")}
                            </span>
                          )}
                        </Td>
                        <Td align="right" className="whitespace-nowrap">
                          <div className="flex justify-end gap-2">
                            <Button variant="outline" size="sm" onClick={() => setTarget(est)}>
                              {director
                                ? t("group.directors.designate.redesignateCta")
                                : t("group.directors.designate.cta")}
                            </Button>
                            {director && (
                              <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => {
                                  setRevokeReason("");
                                  setRevokeTarget({ director, establishmentName: est.name });
                                }}
                              >
                                <UserX className="mr-1 h-3.5 w-3.5" />
                                {t("group.directors.revoke.cta")}
                              </Button>
                            )}
                          </div>
                        </Td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          </CardContent>
        </Card>
      )}

      <DesignateDialog
        establishment={target}
        busy={designateMut.isPending}
        onClose={() => setTarget(null)}
        onSubmit={async (email) => {
          if (!target) return;
          await designateMut.mutateAsync({ establishmentId: target.id, email });
          setTarget(null);
        }}
      />

      <ConfirmDialog
        open={revokeTarget !== null}
        title={
          revokeTarget
            ? t("group.directors.revoke.title", {
                name: revokeTarget.director.user.name,
                establishment: revokeTarget.establishmentName,
              })
            : ""
        }
        description={
          <div className="space-y-3">
            <p>{t("group.directors.revoke.description")}</p>
            <Field label={t("group.directors.revoke.reason")}>
              <Input
                value={revokeReason}
                onChange={(e) => setRevokeReason(e.target.value)}
                placeholder={t("group.directors.revoke.reasonPlaceholder")}
              />
            </Field>
          </div>
        }
        confirmLabel={t("group.directors.revoke.confirm")}
        cancelLabel={t("group.directors.revoke.cancel")}
        variant="destructive"
        loading={revokeMut.isPending}
        onConfirm={async () => {
          if (!revokeTarget) return;
          await revokeMut.mutateAsync({
            userRoleId: revokeTarget.director.id,
            reason: revokeReason.trim() || undefined,
            directorName: revokeTarget.director.user.name,
          });
          setRevokeTarget(null);
        }}
        onClose={() => setRevokeTarget(null)}
      />
    </div>
  );
}

// ---------------------------------------------------------------------------
// Dialogue de désignation
// ---------------------------------------------------------------------------

function DesignateDialog({
  establishment,
  busy,
  onClose,
  onSubmit,
}: {
  establishment: GroupEstablishment | null;
  busy: boolean;
  onClose: () => void;
  onSubmit: (email: string) => Promise<void>;
}) {
  const t = useT();
  const [email, setEmail] = React.useState("");

  React.useEffect(() => {
    if (establishment) setEmail("");
  }, [establishment]);

  if (!establishment) return null;

  return (
    <Modal
      open
      size="sm"
      title={t("group.directors.designate.title", { name: establishment.name })}
      onClose={onClose}
    >
      <form
        className="flex flex-col gap-4 px-6 pb-6 pt-2"
        onSubmit={async (e) => {
          e.preventDefault();
          if (!email.trim()) return;
          await onSubmit(email.trim());
        }}
      >
        <p className="text-sm text-ink-500">
          {t("group.directors.designate.description")}
        </p>
        <Field label={t("group.directors.designate.email")} required>
          <Input
            type="email"
            autoComplete="email"
            autoFocus
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder={t("group.directors.designate.emailPlaceholder")}
            required
          />
        </Field>
        <div className="flex justify-end gap-2 pt-2">
          <Button type="button" variant="outline" onClick={onClose} disabled={busy}>
            {t("group.directors.designate.cancel")}
          </Button>
          <Button
            type="submit"
            variant="primary"
            isLoading={busy}
            disabled={!email.trim() || busy}
          >
            {t("group.directors.designate.confirm")}
          </Button>
        </div>
      </form>
    </Modal>
  );
}

// ---------------------------------------------------------------------------
// Helpers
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
