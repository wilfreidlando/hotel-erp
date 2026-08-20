"use client";

import * as React from "react";
import { useRouter, useSearchParams } from "next/navigation";
import Link from "next/link";
import {
  Building2,
  LogIn,
  LogOut,
  Ban,
  ChevronRight,
  RefreshCw,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import {
  Card,
  CardContent,
  Button,
  Badge,
  PageSpinner,
  EmptyState,
} from "@/presentation/primitives";
import { setActiveEstablishment, useNetworkStatus } from "@hotel-erp/state";
import { useSessionContext } from "@/application/session/session-provider";
import { useGroupDashboard } from "@/features/dashboard/use-group-dashboard";
import { useT } from "@/i18n/i18n";
import { GroupShell } from "@/presentation/layouts/group/group-shell";
import type { GroupDashboardEstablishment, GroupDashboardRoomStats } from "@hotel-erp/domain-types";

/**
 * /group/dashboard — tableau de bord groupe (portail siège client).
 *
 * Surface `(group)` — distincte du portail établissement (cf. ADR-0031).
 * Données : `GET /api/v1/group/dashboard` (résolu côté serveur par
 * `EnsureGroupContext` à partir de `X-Group-Id` émis par `HttpClient`).
 *
 * ## Direction visuelle (D-041 + charte skill)
 * - **Hero consolidé** — la donnée la plus caractéristique du portail
 *   siège : le taux d'occupation consolidé + le périmètre, en chiffres
 *   IBM Plex Mono très grands. Pas de bannière marketing.
 * - **Signature** — la frise chambres segmentée par hôtel (libres
 *   propres · libres sales · occupées · bloquées). Plus informative
 *   qu'une jauge unique ; distinctive du coup d'œil "data-journalisme".
 * - **Palette neutre stricte** — uniquement `ink-*` + `canvas*`. Aucun
 *   `gold`, `ruby`, `emerald`. Le tonal est porté par la **densité
 *   typographique** (display-md en hero, sm dans les KPI, micro dans
 *   les méta), pas par la couleur.
 * - **Six états obligatoires** (cf. `.claude/rules/interfaces.md`) —
 *   chargement (PageSpinner), vide métier (EmptyState), erreur (EmptyState
 *   avec retry), hors-ligne (bandeau inline + retry), droit refusé
 *   (EmptyState avec retour), données périmées (spinner sur le bouton
 *   Rafraîchir).
 * - **Motion sobre** — un seul `animate-spin` (sur le bouton recharger)
 *   pendant un refetch. Pas de reveal, pas de fade.
 *
 * Écart trouvé le 9 août 2026 (session parcours-portails, front) :
 * cette page ne rendait aucune enveloppe (`GroupShell`) — aucune
 * sidebar, aucun bouton de déconnexion sur l'écran le plus consulté
 * du portail groupe. Voir le correctif du même jour sur
 * `establishments/page.tsx` pour le contexte complet.
 */
export default function GroupDashboardPage() {
  return (
    <GroupShell>
      <GroupDashboardContent />
    </GroupShell>
  );
}

function GroupDashboardContent() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const t = useT();
  const { session, hydrated, setEstablishment } = useSessionContext();
  const network = useNetworkStatus();
  const { data, isLoading, error, refetch, isFetching } = useGroupDashboard();

  // Chantier 19 — S-É6 / M4-É13 (20 août 2026) : la garde middleware
  // peut rediriger ici avec `?denied=establishment-required&from=…`
  // quand une session groupe-pur tente une route d'exploitation
  // établissement. On ne l'affiche pas en plein écran : le
  // tableau de bord reste la lecture principale, l'encart
  // « denied » est un bandeau compact au-dessus du hero.
  const deniedFromEstablishment =
    searchParams.get("denied") === "establishment-required";
  const deniedFromPath = searchParams.get("from");

  if (!hydrated) {
    return <PageSpinner label={t("group.dashboard.loading")} />;
  }

  // Garde : session non rattachée à un groupe. Couvre le cas où
  // l'utilisateur a deux rattachements et bascule sur le portail
  // groupe sans avoir activé son groupId.
  if (!session || !session.groupId) {
    return (
      <Notice
        kind="denied"
        title={t("group.dashboard.noGroup.title")}
        description={t("group.dashboard.noGroup.description")}
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/dashboard">{t("group.dashboard.noGroup.action")}</Link>
          </Button>
        }
      />
    );
  }

  // Hors-ligne d'abord : on n'essaie même pas de recharger, on affiche
  // un bandeau stable plutôt qu'un écran vide (règle : "jamais d'écran
  // vide parce que le réseau est tombé").
  if (!network.online) {
    return (
      <Notice
        kind="offline"
        title={t("group.dashboard.outdated.title")}
        description={t("group.dashboard.outdated.since", {
          date: t("group.dashboard.asOfFallback"),
        })}
        action={
          <Button
            variant="outline"
            size="sm"
            onClick={() => void refetch()}
            leftIcon={
              <RefreshCw
                className={cn("h-3.5 w-3.5", isFetching && "animate-spin")}
              />
            }
          >
            {t("group.dashboard.error.retry")}
          </Button>
        }
      />
    );
  }

  if (isLoading || !data) {
    return <PageSpinner label={t("group.dashboard.loading")} />;
  }

  if (error) {
    const denied =
      "status" in error && (error as { status?: number }).status === 403;
    if (denied) {
      return (
        <Notice
          kind="denied"
          title={t("group.dashboard.error.title")}
          description={t("group.dashboard.noGroup.description")}
          action={
            <Button asChild variant="outline" size="sm">
              <Link href="/dashboard">{t("group.dashboard.noGroup.action")}</Link>
            </Button>
          }
        />
      );
    }
    return (
      <Notice
        kind="error"
        title={t("group.dashboard.error.title")}
        description={t("group.dashboard.error.description")}
        action={
          <Button variant="outline" size="sm" onClick={() => void refetch()}>
            {t("group.dashboard.error.retry")}
          </Button>
        }
      />
    );
  }

  const { totals, establishments: perHotel } = data;
  const isStale = isFetching;

  if (perHotel.length === 0) {
    return (
      <Notice
        kind="empty"
        title={t("group.dashboard.empty.title")}
        description={t("group.dashboard.empty.description")}
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/group/establishments">
              {t("group.dashboard.empty.action")}
            </Link>
          </Button>
        }
      />
    );
  }

  if (perHotel.length === 1) {
    return (
      <Notice
        kind="empty"
        title={t("group.dashboard.singleEstablishment.title")}
        description={t("group.dashboard.singleEstablishment.description")}
        action={
          <Button asChild variant="outline" size="sm">
            <Link href="/dashboard">
              {t("group.dashboard.singleEstablishment.action")}
            </Link>
          </Button>
        }
      />
    );
  }

  return (
    <div className="space-y-10">
      {/* Chantier 19 — S-É6 : bandeau de refus explicite quand la
          garde middleware a redirigé une session groupe-pur hors
          d'une route d'exploitation. Pas un blocage brutal :
          l'utilisateur voit pourquoi il a été ramené ici. */}
      {deniedFromEstablishment ? (
        <Notice
          kind="denied"
          title={t("group.dashboard.denied.title")}
          description={
            deniedFromPath
              ? t("group.dashboard.denied.descriptionWithPath", { path: deniedFromPath })
              : t("group.dashboard.denied.description")
          }
        />
      ) : null}

      {/* Hero consolidé — la thèse du portail siège. */}
      <Hero
        groupName={data.group_name}
        asOf={data.as_of}
        occupancy={totals.rooms_occupancy_pct}
        occupied={totals.rooms_occupied}
        total={totals.rooms_total}
        perimeter={perHotel.length}
        isStale={isStale}
        onRefresh={() => void refetch()}
      />

      {/* Frise chambres consolidée */}
      <RoomsBreakdown totals={totals} />

      {/* Comparatif par établissement — la signature. */}
      <Card>
        <CardContent className="px-0 py-0">
          <header className="flex items-end justify-between gap-6 border-b border-ink-100 px-6 pb-4 pt-6">
            <div>
              <h2 className="font-display text-lg font-medium tracking-tight text-ink-900">
                {t("group.dashboard.perEstablishment.title")}
              </h2>
              <p className="mt-1 text-xs text-ink-500">
                {t("group.dashboard.perEstablishment.subtitle")}
              </p>
            </div>
            <span className="font-mono text-[10px] uppercase tracking-[0.2em] text-ink-400">
              {perHotel.length} / {perHotel.length}
            </span>
          </header>
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead>
                <tr className="border-b border-ink-100 text-left">
                  <Th>{t("group.dashboard.perEstablishment.table.hotel")}</Th>
                  <Th align="right">
                    {t("group.dashboard.perEstablishment.table.rooms")}
                  </Th>
                  <Th align="right" className="w-[28%]">
                    {t("group.dashboard.perEstablishment.table.occupancy")}
                  </Th>
                  <Th align="right">
                    {t("group.dashboard.perEstablishment.table.movement")}
                  </Th>
                  <Th align="right" className="w-[1%] whitespace-nowrap">
                    {t("group.dashboard.perEstablishment.table.open")}
                  </Th>
                </tr>
              </thead>
              <tbody className="divide-y divide-ink-100">
                {perHotel.map((h) => (
                  <HotelRow
                    key={h.id}
                    hotel={h}
                    isCurrent={h.id === session.establishmentId}
                    onSwitch={async () => {
                      // Chantier 19 — S-É6 / M4-É13 : il faut
                      // attendre que `setEstablishment` ait fini
                      // (localStorage + cookie de routage re-minté)
                      // AVANT `router.push`. Sinon, le middleware
                      // lit l'ancien cookie (eid null) et redirige
                      // immédiatement vers /group/dashboard avec
                      // le paramètre `denied`.
                      await setEstablishment(h.id);
                      router.push("/dashboard");
                    }}
                  />
                ))}
              </tbody>
              <tfoot>
                <tr className="border-t-2 border-ink-200 bg-canvas-subtle/30">
                  <Td className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
                    {t("group.dashboard.perEstablishment.summary")}
                  </Td>
                  <Td align="right" className="font-mono text-sm tabular-nums text-ink-900">
                    {totals.rooms_total}
                  </Td>
                  <Td align="right">
                    <SegmentedBar rooms={totals} />
                  </Td>
                  <Td align="right" className="font-mono text-sm tabular-nums text-ink-900">
                    {totals.arrivals_today} / {totals.departures_today}
                  </Td>
                  <Td />
                </tr>
              </tfoot>
            </table>
          </div>
        </CardContent>
      </Card>
    </div>
  );
}

// ---------------------------------------------------------------------------
// Hero — la thèse du portail siège. Pas une bannière marketing.
// ---------------------------------------------------------------------------

function Hero({
  groupName,
  asOf,
  occupancy,
  occupied,
  total,
  perimeter,
  isStale,
  onRefresh,
}: {
  groupName: string;
  asOf: string;
  occupancy: number;
  occupied: number;
  total: number;
  perimeter: number;
  isStale: boolean;
  onRefresh: () => void;
}) {
  const t = useT();
  return (
    <section className="border-b border-ink-100 pb-10">
      <div className="flex flex-wrap items-end justify-between gap-x-8 gap-y-6">
        <div className="min-w-0">
          <p className="font-mono text-[10px] uppercase tracking-[0.25em] text-ink-500">
            {t("group.dashboard.kicker")}
          </p>
          <h1 className="mt-3 truncate font-display text-3xl font-medium tracking-tight text-ink-900 sm:text-4xl">
            {groupName}
          </h1>
          <p className="mt-2 text-sm text-ink-500">
            {t("group.dashboard.perimeter", { count: perimeter })}
            {" · "}
            {t("group.dashboard.asOf", { date: formatAsOf(asOf) })}
          </p>
        </div>

        <button
          type="button"
          onClick={onRefresh}
          aria-label={t("group.dashboard.refresh")}
          className={cn(
            "inline-flex items-center gap-2 self-end rounded-md border border-ink-200 bg-canvas px-3 py-1.5 text-xs font-medium text-ink-600 transition-colors",
            "hover:border-ink-300 hover:bg-canvas-subtle hover:text-ink-900",
            "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink-900 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas",
          )}
        >
          <RefreshCw className={cn("h-3.5 w-3.5", isStale && "animate-spin")} />
          {t("group.dashboard.refresh")}
        </button>
      </div>

      {/* Chiffre de thèse — occupation consolidée */}
      <div className="mt-10 flex items-baseline gap-6">
        <p className="font-display text-7xl font-medium leading-none tabular-nums tracking-tight text-ink-900 sm:text-8xl">
          {occupancy}
          <span className="ml-1 font-display text-3xl text-ink-500">%</span>
        </p>
        <div className="border-l border-ink-200 pl-6">
          <p className="font-mono text-[10px] uppercase tracking-[0.2em] text-ink-500">
            {t("group.dashboard.totals.occupancyPct")}
          </p>
          <p className="mt-1.5 font-display text-sm text-ink-700">
            {t("group.dashboard.totals.occupancyHint", { occupied, total })}
          </p>
        </div>
      </div>
    </section>
  );
}

// ---------------------------------------------------------------------------
// Frise chambres consolidée — la deuxième vue distinctive.
// ---------------------------------------------------------------------------

function RoomsBreakdown({ totals }: { totals: { rooms_total: number; rooms_vacant_clean: number; rooms_vacant_dirty: number; rooms_occupied: number; rooms_blocked: number; rooms_out_of_service: number } }) {
  const t = useT();
  const items = [
    { label: t("group.dashboard.totals.roomsVacantClean"), value: totals.rooms_vacant_clean, weight: "bg-ink-100" },
    { label: t("group.dashboard.totals.roomsVacantDirty"), value: totals.rooms_vacant_dirty, weight: "bg-ink-300" },
    { label: t("group.dashboard.totals.roomsOccupied"), value: totals.rooms_occupied, weight: "bg-ink-700" },
    { label: t("group.dashboard.totals.roomsBlocked"), value: totals.rooms_blocked, weight: "bg-ink-400" },
  ];
  const total = totals.rooms_total || 1;
  return (
    <section aria-labelledby="breakdown-label" className="grid grid-cols-1 gap-x-12 gap-y-4 lg:grid-cols-[1fr_2fr]">
      <p
        id="breakdown-label"
        className="font-mono text-[10px] uppercase tracking-[0.2em] text-ink-500"
      >
        {t("group.dashboard.perEstablishment.title")}
      </p>
      <div>
        <div className="flex h-2 w-full overflow-hidden rounded-full bg-canvas-subtle" aria-hidden>
          {items.map((it) => (
            <div
              key={it.label}
              className={it.weight}
              style={{ width: `${(it.value / total) * 100}%` }}
            />
          ))}
        </div>
        <dl className="mt-4 grid grid-cols-2 gap-x-8 gap-y-3 sm:grid-cols-4">
          {items.map((it) => (
            <div key={it.label}>
              <dt className="font-mono text-[10px] uppercase tracking-[0.15em] text-ink-500">
                {it.label}
              </dt>
              <dd className="mt-1 font-display text-2xl tabular-nums text-ink-900">
                {it.value}
              </dd>
            </div>
          ))}
        </dl>
      </div>
    </section>
  );
}

// ---------------------------------------------------------------------------
// Tableau — une ligne par hôtel, avec frise segmentée.
// ---------------------------------------------------------------------------

function HotelRow({
  hotel,
  isCurrent,
  onSwitch,
}: {
  hotel: GroupDashboardEstablishment;
  isCurrent: boolean;
  onSwitch: () => void;
}) {
  const t = useT();
  return (
    <tr className="group hover:bg-canvas-subtle/30">
      <Td>
        <div className="flex items-center gap-2">
          <p className="font-medium text-ink-900">{hotel.name}</p>
          {isCurrent && (
            <Badge variant="outline">
              {t("group.dashboard.perEstablishment.current")}
            </Badge>
          )}
        </div>
        <p className="mt-0.5 font-mono text-[10px] text-ink-500">
          {hotel.code} · {hotel.country_code} · {hotel.currency}
        </p>
      </Td>
      <Td align="right">
        <p className="font-display text-base tabular-nums text-ink-900">
          {hotel.rooms.total}
        </p>
        <p className="mt-0.5 font-mono text-[10px] text-ink-500">
          {hotel.rooms.vacant_clean} · {hotel.rooms.vacant_dirty}
        </p>
      </Td>
      <Td>
        <div className="flex items-center gap-3">
          <SegmentedBar rooms={hotel.rooms} />
          <span className="font-mono text-sm tabular-nums text-ink-900">
            {hotel.rooms.occupancy_pct}%
          </span>
        </div>
      </Td>
      <Td align="right">
        <p className="font-display text-base tabular-nums text-ink-900">
          <span>{hotel.arrivals_today}</span>
          <span className="mx-1.5 text-ink-300">/</span>
          <span>{hotel.departures_today}</span>
        </p>
        <p className="mt-0.5 font-mono text-[10px] text-ink-500">
          {t("group.dashboard.perEstablishment.arrivals")} ·{" "}
          {t("group.dashboard.perEstablishment.departures")}
        </p>
      </Td>
      <Td align="right" className="whitespace-nowrap">
        {isCurrent ? (
          <span className="font-mono text-[10px] uppercase tracking-[0.15em] text-ink-400">
            {t("group.dashboard.perEstablishment.active")}
          </span>
        ) : (
          <button
            type="button"
            onClick={onSwitch}
            className={cn(
              "inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-ink-600 transition-colors",
              "hover:bg-canvas-subtle hover:text-ink-900",
              "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink-900 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas",
            )}
          >
            {t("group.dashboard.perEstablishment.open")}
            <ChevronRight className="h-3.5 w-3.5" />
          </button>
        )}
      </Td>
    </tr>
  );
}

// Frise segmentée — la signature visuelle de cette page. Quatre
// paliers en densité d'encre (très claire → foncée). Aucun accent
// saturé, conforme à D-041 §3. La règle « ne pas écrire un solde mais
// des faits » inspire cette représentation : on voit la répartition,
// pas un pourcentage abstrait.
function SegmentedBar({ rooms }: { rooms: GroupDashboardRoomStats }) {
  const total = rooms.total || 1;
  const segments = [
    { value: rooms.vacant_clean, fill: "bg-ink-100" },
    { value: rooms.vacant_dirty, fill: "bg-ink-300" },
    { value: rooms.occupied, fill: "bg-ink-700" },
    { value: rooms.blocked + rooms.out_of_service, fill: "bg-ink-400" },
  ];
  return (
    <div
      role="img"
      aria-label={`${rooms.vacant_clean} propres, ${rooms.vacant_dirty} sales, ${rooms.occupied} occupées, ${rooms.blocked + rooms.out_of_service} bloquées sur ${rooms.total}`}
      className="flex h-1.5 w-full max-w-[180px] overflow-hidden rounded-full bg-canvas-subtle"
    >
      {segments.map((s) =>
        s.value > 0 ? (
          <div
            key={s.fill}
            className={s.fill}
            style={{ width: `${(s.value / total) * 100}%` }}
          />
        ) : null,
      )}
    </div>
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
  kind: "denied" | "error" | "empty" | "offline";
  title: string;
  description: string;
  action?: React.ReactNode;
}) {
  // Pour "empty", on garde l'EmptyState (illustration centrée).
  // Pour les trois autres (erreur, refus, hors-ligne), un encart
  // compact inline est plus adapté — moins de surface perdue, plus
  // rapide à scanner. C'est l'application du principe "match complexity
  // to vision".
  if (kind === "empty") {
    return (
      <EmptyState
        icon={<Building2 className="h-6 w-6" />}
        title={title}
        description={description}
        action={action}
      />
    );
  }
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

/**
 * Formate un horodatage ISO en libellé FR lisible — pas de code ISO,
 * pas de timestamp Unix. Le contexte métier hôtelier parle en
 * « aujourd'hui 14:32 », pas en « 2026-08-09T14:32:18Z ».
 */
function formatAsOf(iso: string): string {
  try {
    const d = new Date(iso);
    return d.toLocaleString("fr-FR", {
      day: "2-digit",
      month: "short",
      hour: "2-digit",
      minute: "2-digit",
    });
  } catch {
    return iso;
  }
}