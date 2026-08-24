"use client";

import * as React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { Users, Plus, ShieldAlert, Star } from "lucide-react";
import {
  PageHeader,
  Button,
  Input,
  Select,
  Badge,
  Card,
  PageSpinner,
  EmptyState,
  PageError,
  DataTable,
} from "@/presentation/primitives";
import { useGuestList, useCreateGuest } from "./use-guest-list";
import { GuestCreateDialog } from "./guest-create-dialog";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { formatRelative } from "@/presentation/formatters";
import type { GuestDTO } from "@hotel-erp/api-client/modules/guests";

const VIP_LABEL: Record<NonNullable<GuestDTO["vip_status"]>, string> = {
  SILVER: "VIP Argent",
  GOLD: "VIP Or",
  PLATINUM: "VIP Platine",
};

/**
 * Liste des clients (M24) — Chantier 27, lot lourd.
 *
 * La fiche détail (`/guests/[id]`) existait déjà, complète et
 * fonctionnelle, mais orpheline : aucun écran ne menait vers elle.
 * Cette liste comble ce trou et devient le point d'entrée réel du
 * module côté back-office établissement.
 *
 * Pas de pagination visible dans l'écran (même limite que les autres
 * listes back-office du dépôt — Chambres, Stocks, Achats — aucune
 * n'expose de contrôle page suivante/précédente aujourd'hui) : la
 * recherche sert de filtre principal, `per_page` reste généreux.
 */
export function GuestListPage() {
  const router = useRouter();
  const [search, setSearch] = React.useState("");
  const [blacklistFilter, setBlacklistFilter] = React.useState("");
  const [vipFilter, setVipFilter] = React.useState("");
  const [createOpen, setCreateOpen] = React.useState(false);

  const params = React.useMemo(
    () => ({
      search: search.trim() || undefined,
      blacklisted: blacklistFilter === "" ? undefined : blacklistFilter === "1",
      vip: vipFilter === "" ? undefined : vipFilter === "1",
      per_page: 50,
    }),
    [search, blacklistFilter, vipFilter],
  );

  const { data, isLoading, isFetching, error, refetch, dataUpdatedAt } = useGuestList(params);
  const createGuest = useCreateGuest();

  const guests = data?.data ?? [];

  if (isLoading) return <PageSpinner label="Chargement des clients…" />;

  if (error) {
    return (
      <PageError
        kind="load"
        description={friendlyApiMessage(error, "le chargement des clients")}
        onRetry={() => void refetch()}
      />
    );
  }

  const hasFilters = !!search || blacklistFilter !== "" || vipFilter !== "";

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 24"
        title="Clients"
        description="Fiches clients de l'établissement — identité, statut VIP, liste noire. Chaque établissement possède ses propres fiches."
        actions={
          <Button
            variant="primary"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => setCreateOpen(true)}
          >
            Nouveau client
          </Button>
        }
      />

      <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
        <Input
          type="search"
          placeholder="Rechercher par nom, email ou téléphone…"
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          className="max-w-sm"
        />
        <Select
          value={blacklistFilter}
          onChange={(e) => setBlacklistFilter(e.target.value)}
          className="w-52"
        >
          <option value="">Tous les statuts</option>
          <option value="1">En liste noire</option>
          <option value="0">Hors liste noire</option>
        </Select>
        <Select
          value={vipFilter}
          onChange={(e) => setVipFilter(e.target.value)}
          className="w-40"
        >
          <option value="">VIP et non-VIP</option>
          <option value="1">VIP uniquement</option>
          <option value="0">Non-VIP uniquement</option>
        </Select>
      </div>

      <p className="text-xs text-ink-500">
        <span className="font-mono tabular-nums text-ink-900">{guests.length}</span> client
        {guests.length > 1 ? "s" : ""}
        {isFetching && !isLoading ? " · actualisation…" : dataUpdatedAt ? (
          <> · actualisé {formatRelative(new Date(dataUpdatedAt).toISOString())}</>
        ) : null}
      </p>

      {guests.length === 0 ? (
        <EmptyState
          icon={<Users className="h-6 w-6" />}
          title={hasFilters ? "Aucun client ne correspond" : "Aucun client enregistré"}
          description={
            hasFilters
              ? "Aucune fiche ne correspond à ces critères. Essayez une autre recherche."
              : "Créez la première fiche client à l'arrivée d'un voyageur ou pendant une réservation."
          }
          action={
            !hasFilters ? (
              <Button leftIcon={<Plus className="h-4 w-4" />} onClick={() => setCreateOpen(true)}>
                Nouveau client
              </Button>
            ) : undefined
          }
        />
      ) : (
        <Card>
          <DataTable<GuestDTO>
            rowKey={(g) => g.id}
            onRowClick={(g) => router.push(`/guests/${g.id}`)}
            columns={[
              {
                key: "name",
                header: "Client",
                cell: (g) => (
                  <div>
                    <Link
                      href={`/guests/${g.id}`}
                      className="font-medium text-ink-900 hover:text-gold-700"
                      onClick={(e) => e.stopPropagation()}
                    >
                      {g.full_name}
                    </Link>
                    {g.nationality && (
                      <p className="text-xs text-ink-400">{g.nationality}</p>
                    )}
                  </div>
                ),
              },
              {
                key: "contact",
                header: "Contact",
                cell: (g) => (
                  <div className="text-sm text-ink-600">
                    <p>{g.email ?? "—"}</p>
                    <p className="text-ink-400">{g.phone ?? "—"}</p>
                  </div>
                ),
              },
              {
                key: "status",
                header: "Statut",
                cell: (g) => (
                  <div className="flex flex-wrap gap-1.5">
                    {g.is_vip && g.vip_status && (
                      <Badge variant="gold">
                        <Star className="mr-1 h-3 w-3" />
                        {VIP_LABEL[g.vip_status]}
                      </Badge>
                    )}
                    {g.is_blacklisted && (
                      <Badge variant="danger" title={g.blacklist_reason ?? undefined}>
                        <ShieldAlert className="mr-1 h-3 w-3" />
                        Liste noire
                      </Badge>
                    )}
                    {!g.is_vip && !g.is_blacklisted && (
                      <span className="text-xs text-ink-400">—</span>
                    )}
                  </div>
                ),
              },
            ]}
            rows={guests}
          />
        </Card>
      )}

      <GuestCreateDialog
        open={createOpen}
        onClose={() => setCreateOpen(false)}
        onSubmit={async (payload) => {
          const created = await createGuest.mutateAsync(payload);
          setCreateOpen(false);
          router.push(`/guests/${created.id}`);
        }}
        submitting={createGuest.isPending}
      />
    </div>
  );
}
