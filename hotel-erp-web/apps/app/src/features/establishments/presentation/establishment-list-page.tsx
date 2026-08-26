"use client";

import * as React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  Plus,
  X,
  Building2,
  Sparkles,
  Hotel as HotelIcon,
  ArrowRight,
  Settings,
} from "lucide-react";
import {
  PageHeader,
  Button,
  Input,
  Select,
  Card,
  CardContent,
  PageSpinner,
  EmptyState,
  Badge,
  Modal,
  Field,
  PageError,
  ConfirmDialog,
  DataTable,
  Tooltip,
} from "@/presentation/primitives";
import { friendlyApiMessage, useApiError } from "@/presentation/use-api-error";
import { ESTABLISHMENT_STATUS_LABELS } from "@/presentation/status/status-labels";
import {
  useEstablishmentList,
  useCreateEstablishment,
  useUpdateEstablishment,
  useDeleteEstablishment,
  useGroupList,
  useBrandList,
} from "../hooks";
import { useCurrentSubscription } from "@/features/subscription/hooks";
import { useCurrencyList } from "@/features/configuration/hooks";
import { AddHotelSheet } from "./add-hotel-sheet";
import {
  DEFAULT_COUNTRY_CODE,
  DEFAULT_CURRENCY_CODE,
} from "@/presentation/constants/countries";
import { TIMEZONES } from "@/presentation/constants/timezones";
import {
  ESTABLISHMENT_STATUS_VARIANTS as STATUS_VARIANTS,
} from "../status-variants";
import type {
  Establishment,
  EstablishmentCategory,
  EstablishmentStatus,
} from "@hotel-erp/domain-types";
import type { StatusVariant } from "@/presentation/primitives";

const STATUS_LABEL: Record<string, string> = ESTABLISHMENT_STATUS_LABELS;

const STATUSES: EstablishmentStatus[] = [
  "draft",
  "active",
  "paused",
  "archived",
];

const CATEGORIES: EstablishmentCategory[] = [
  "hotel",
  "residence",
  "resort",
  "motel",
  "auberge",
  "apartment",
];

const STATUS_LABEL_MAP: Record<EstablishmentCategory, string> = {
  hotel: "Hôtel",
  residence: "Résidence",
  resort: "Resort",
  motel: "Motel",
  auberge: "Auberge",
  apartment: "Appartement",
};

export function EstablishmentListPage() {
  const router = useRouter();
  const [search, setSearch] = React.useState("");
  const [status, setStatus] = React.useState<EstablishmentStatus | "">("");
  const [openCreate, setOpenCreate] = React.useState(false);
  const [openAddHotel, setOpenAddHotel] = React.useState(false);
  const [editing, setEditing] = React.useState<Establishment | null>(null);

  const { data, isLoading, error } = useEstablishmentList({
    search: search || undefined,
    status: status || undefined,
  });
  const currentSub = useCurrentSubscription();
  const del = useDeleteEstablishment();
  const { showError } = useApiError();
  const [archiving, setArchiving] = React.useState<Establishment | null>(null);

  const items = data?.data ?? [];
  const activeCount = items.filter(
    (e) => e.status !== "archived",
  ).length;
  const planMax = currentSub.data?.plan?.included_establishments ?? 0;
  const isAtLimit = planMax > 0 && activeCount >= planMax;
  const groupId = items[0]?.group_id;

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 1"
        title="Établissements"
        description="Vue d'ensemble de votre portefeuille. La création d'un établissement est rattachée au groupe actif ; le serveur résout automatiquement `group_id`."
        actions={
          <div className="flex items-center gap-2">
            <Button
              variant="gold"
              leftIcon={<Plus className="h-4 w-4" />}
              onClick={() => setOpenAddHotel(true)}
              disabled={!groupId || isAtLimit}
              title={
                isAtLimit
                  ? `Limite du plan ${currentSub.data?.plan?.code ?? ""} atteinte`
                  : "Ajouter un hôtel à votre groupe"
              }
            >
              Ajouter un hôtel
            </Button>
            <Button
              variant="outline"
              leftIcon={<Building2 className="h-4 w-4" />}
              onClick={() => setOpenCreate(true)}
            >
              Configuration avancée
            </Button>
          </div>
        }
      />

      <Card>
        <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
          <Input
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Rechercher par nom…"
          />
          <Select
            value={status}
            onChange={(e) => setStatus(e.target.value as EstablishmentStatus | "")}
            className="sm:w-56"
          >
            <option value="">Tous les statuts</option>
            {STATUSES.map((s) => (
              <option key={s} value={s}>
                {STATUS_LABEL[s]}
              </option>
            ))}
          </Select>
          {(status || search) && (
            <Button
              variant="ghost"
              size="sm"
              leftIcon={<X className="h-3.5 w-3.5" />}
              onClick={() => {
                setStatus("");
                setSearch("");
              }}
            >
              Réinitialiser
            </Button>
          )}
        </CardContent>
      </Card>

      {/* Plan quota card — visible when the user is on a paid plan */}
      {currentSub.data && (
        <Card>
          <CardContent className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div className="flex items-center gap-3">
              <div className="flex h-9 w-9 items-center justify-center rounded-md bg-canvas-subtle text-gold-700">
                <HotelIcon className="h-4 w-4" aria-hidden />
              </div>
              <div>
                <p className="text-sm font-medium text-ink-900">
                  Plan{" "}
                  <span className="font-display">
                    {currentSub.data.plan?.name ?? "—"}
                  </span>
                </p>
                <p className="text-xs text-ink-500">
                  <span className="font-mono tabular-nums text-ink-900">
                    {activeCount}
                  </span>{" "}
                  hôtel{activeCount > 1 ? "s" : ""} actif
                  {activeCount > 1 ? "s" : ""} ·{" "}
                  {planMax === 0 || planMax >= 999
                    ? "illimité"
                    : `Quota : ${activeCount} / ${planMax}`}
                </p>
              </div>
            </div>
            {isAtLimit ? (
              <Button
                variant="gold"
                size="sm"
                leftIcon={<Sparkles className="h-3.5 w-3.5" />}
                rightIcon={<ArrowRight className="h-3.5 w-3.5" />}
                onClick={() => router.push("/subscription")}
              >
                Passer au plan supérieur
              </Button>
            ) : planMax > 0 ? (
              <p className="text-[11px] text-ink-500">
                Vous pouvez encore ajouter{" "}
                <span className="font-mono tabular-nums text-ink-900">
                  {planMax - activeCount}
                </span>{" "}
                hôtel{planMax - activeCount > 1 ? "s" : ""}.
              </p>
            ) : null}
          </CardContent>
        </Card>
      )}

      {isLoading && <PageSpinner label="Chargement des établissements…" />}
      {error && (
        <PageError kind="load" description={friendlyApiMessage(error)} />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          title="Aucun établissement"
          description="Créez votre premier établissement pour commencer."
        />
      )}

      {!isLoading && !error && items.length > 0 && (
        <Card>
          <table className="w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Nom
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Pays
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Devise
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Catégorie
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Statut
                </th>
                <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {items.map((e) => (
                <tr
                  key={e.id}
                  className="transition-colors hover:bg-canvas-subtle/60"
                >
                  <td className="px-6 py-4">
                    <p className="font-display text-base text-ink-900">
                      {e.name}
                    </p>
                    {e.legal_name && (
                      <p className="text-xs text-ink-500">{e.legal_name}</p>
                    )}
                  </td>
                  <td className="px-6 py-4 font-mono text-xs uppercase tracking-wider text-ink-500">
                    {e.country_code}
                  </td>
                  <td className="px-6 py-4 text-sm tabular-nums text-ink-700">
                    {e.currency}
                  </td>
                  <td className="px-6 py-4 text-sm text-ink-700">
                    {e.category ? STATUS_LABEL_MAP[e.category] : "—"}
                  </td>
                  <td className="px-6 py-4">
                    <Badge variant={STATUS_VARIANTS[e.status] as StatusVariant}>
                      {STATUS_LABEL[e.status]}
                    </Badge>
                  </td>
                  <td className="px-6 py-4">
                    <div className="flex items-center justify-end gap-2">
                      <Link
                        href={`/establishments/${e.id}`}
                        aria-label={`Voir le détail de ${e.name}`}
                      >
                        <Button variant="outline" size="sm">
                          Voir
                        </Button>
                      </Link>
                      {(e.status === "draft" || e.status === "paused") ? (
                        <Link
                          href={`/establishments/${e.id}/setup`}
                          aria-label={`Préparer l'ouverture de ${e.name}`}
                        >
                          <Button
                            variant="gold"
                            size="sm"
                            leftIcon={<Settings className="h-3.5 w-3.5" />}
                          >
                            Mettre en exploitation
                          </Button>
                        </Link>
                      ) : null}
                      <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => setEditing(e)}
                      >
                        Modifier
                      </Button>
                      <Button
                        variant="outline"
                        size="sm"
                        onClick={() => setArchiving(e)}
                      >
                        Archiver
                      </Button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </Card>
      )}

      {openCreate && (
        <EstablishmentSheet mode="create" onClose={() => setOpenCreate(false)} />
      )}
      {openAddHotel && groupId && (
        <AddHotelSheet
          open={openAddHotel}
          onClose={() => setOpenAddHotel(false)}
          groupId={groupId}
          currentPlanCode={currentSub.data?.plan?.code}
        />
      )}
      {editing && (
        <EstablishmentSheet
          mode="edit"
          initial={editing}
          onClose={() => setEditing(null)}
        />
      )}

      <ConfirmDialog
        open={!!archiving}
        title="Archiver cet établissement ?"
        description={`« ${archiving?.name ?? ""} » sera archivé. Les séjours en cours ne sont pas affectés.`}
        confirmLabel="Archiver"
        variant="destructive"
        loading={del.isPending}
        onConfirm={() => {
          if (archiving) del.mutate(archiving.id);
          setArchiving(null);
        }}
        onClose={() => setArchiving(null)}
      />
    </div>
  );
}

/**
 * Sheet for creating or editing an Establishment. The create payload
 * intentionally omits `group_id` — the backend resolves it from the
 * user's context (X-Group-Id header or active establishment). When
 * editing, the backend resource includes the `group_id`.
 */
function EstablishmentSheet({
  mode,
  initial,
  onClose,
}: {
  mode: "create" | "edit";
  initial?: Establishment;
  onClose: () => void;
}) {
  const create = useCreateEstablishment();
  const update = useUpdateEstablishment();
  const mutation = mode === "create" ? create : update;

  // M6 source of truth for currencies — the dropdown is driven by
  // what the operator has configured in Configuration → Currencies.
  // The fallback (DEFAULT_CURRENCY_CODE) is preserved when no list
  // has loaded yet, so the form stays usable on slow connections.
  const { data: currenciesPage } = useCurrencyList();
  const currencies = currenciesPage?.data ?? [];

  const [name, setName] = React.useState(initial?.name ?? "");
  const [legalName, setLegalName] = React.useState(initial?.legal_name ?? "");
  const [country, setCountry] = React.useState(initial?.country_code ?? DEFAULT_COUNTRY_CODE);
  const [timezone, setTimezone] = React.useState(initial?.timezone ?? "Africa/Douala");
  const [currency, setCurrency] = React.useState(initial?.currency ?? DEFAULT_CURRENCY_CODE);
  const [category, setCategory] = React.useState<EstablishmentCategory | "">(
    initial?.category ?? "",
  );
  const [starRating, setStarRating] = React.useState<string>(
    initial?.star_rating ? String(initial.star_rating) : "",
  );
  const [checkIn, setCheckIn] = React.useState(initial?.check_in_time ?? "15:00");
  const [checkOut, setCheckOut] = React.useState(initial?.check_out_time ?? "11:00");
  const [status, setStatus] = React.useState<EstablishmentStatus>(
    initial?.status ?? "draft",
  );
  const [errors, setErrors] = React.useState<Record<string, string>>({});

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    const local: Record<string, string> = {};
    if (!name.trim()) local.name = "Nom requis.";
    if (country.length !== 2) local.country = "Code ISO 2 lettres.";
    if (!timezone) local.timezone = "Fuseau requis.";
    if (currency.length !== 3) local.currency = "Code devise ISO 4217.";
    setErrors(local);
    if (Object.keys(local).length > 0) return;
    if (mode === "create") {
      create.mutate(
        {
          name: name.trim(),
          legal_name: legalName.trim() || null,
          country_code: country.toUpperCase(),
          timezone,
          currency: currency.toUpperCase(),
          category: (category || null) as EstablishmentCategory | null,
          star_rating: starRating ? Number(starRating) : null,
          check_in_time: checkIn,
          check_out_time: checkOut,
        },
        { onSuccess: () => onClose() },
      );
    } else {
      update.mutate(
        {
          id: initial!.id,
          input: {
            name: name.trim(),
            legal_name: legalName.trim() || null,
            country_code: country.toUpperCase(),
            timezone,
            currency: currency.toUpperCase(),
            category: (category || null) as EstablishmentCategory | null,
            star_rating: starRating ? Number(starRating) : null,
            check_in_time: checkIn,
            check_out_time: checkOut,
            status,
          },
        },
        { onSuccess: () => onClose() },
      );
    }
  };

  return (
    <Modal size="lg"
      open
      onClose={onClose}
      title={mode === "create" ? "Nouvel établissement" : `Modifier ${initial?.name ?? ""}`}
      description={
        mode === "create"
          ? "Le `group_id` sera résolu automatiquement par le backend à partir du contexte utilisateur."
          : "Chaque champ modifiable peut être laissé vide pour conserver la valeur existante."
      }
    >
      <form onSubmit={submit} className="flex flex-col gap-5 px-6 pb-8 pt-6">
        <Field label="Nom commercial" required error={errors.name}>
          <Input
            value={name}
            onChange={(e) => setName(e.target.value)}
            invalid={!!errors.name}
            maxLength={128}
          />
        </Field>
        <Field label="Raison sociale" optional>
          <Input
            value={legalName}
            onChange={(e) => setLegalName(e.target.value)}
            maxLength={128}
          />
        </Field>
        <div className="grid grid-cols-3 gap-4">
          <Field label="Pays" required error={errors.country}>
            <Input
              value={country}
              onChange={(e) => setCountry(e.target.value.toUpperCase())}
              maxLength={2}
              invalid={!!errors.country}
            />
          </Field>
          <Field label="Devise" required error={errors.currency}>
            <Tooltip description="Choisissez la devise de l'établissement. La liste vient de Configuration → Devises — l'opérateur y ajoute les devises qu'il accepte (par exemple XAF et EUR pour un hôtel frontalier).">
              <select
                value={currency}
                onChange={(e) => setCurrency(e.target.value)}
                className="h-10 w-full rounded-control border border-ink-200 bg-canvas px-3 text-sm text-ink-900"
                disabled={currencies.length === 0}
              >
                {currencies.length === 0 ? (
                  <option value={DEFAULT_CURRENCY_CODE}>
                    {DEFAULT_CURRENCY_CODE} (par défaut)
                  </option>
                ) : (
                  <>
                    {!currencies.some((c) => c.code === currency) && (
                      <option value={currency}>{currency} (actuel)</option>
                    )}
                    {currencies.map((c) => (
                      <option key={c.code} value={c.code}>
                        {c.code} — {c.name}
                        {c.is_base ? " (de référence)" : ""}
                      </option>
                    ))}
                  </>
                )}
              </select>
            </Tooltip>
          </Field>
          <Field label="Étoiles" optional>
            <Input
              type="number"
              min={1}
              max={5}
              value={starRating}
              onChange={(e) => setStarRating(e.target.value)}
            />
          </Field>
        </div>
        <div className="grid grid-cols-2 gap-4">
          <Tooltip description="Fuseau horaire IANA officiel. La liste est Africa-first (Cameroun premier marché) puis couvre l'Europe, les Amériques, l'Asie et l'Océanie. Le fuseau détermine l'affichage de toutes les heures dans l'interface.">
            <Field label="Fuseau" required error={errors.timezone}>
              <select
                value={timezone}
                onChange={(e) => setTimezone(e.target.value)}
                className={`h-10 w-full rounded-control border bg-canvas px-3 text-sm text-ink-900 ${
                  errors.timezone
                    ? "border-ruby-500 focus:ring-ruby-500"
                    : "border-ink-200 hover:border-ink-300"
                }`}
              >
                {!TIMEZONES.some((tz) => tz.value === timezone) && (
                  <option value={timezone}>{timezone} (personnalisé)</option>
                )}
                {TIMEZONES.map((tz) => (
                  <option key={tz.value} value={tz.value}>
                    {tz.label}
                  </option>
                ))}
              </select>
            </Field>
          </Tooltip>
          <Field label="Catégorie" optional>
            <Select
              value={category}
              onChange={(e) =>
                setCategory(e.target.value as EstablishmentCategory | "")
              }
            >
              <option value="">— Aucune —</option>
              {CATEGORIES.map((c) => (
                <option key={c} value={c}>
                  {STATUS_LABEL_MAP[c]}
                </option>
              ))}
            </Select>
          </Field>
        </div>
        <div className="grid grid-cols-3 gap-4">
          <Field label="Arrivée" required hint="HH:MM">
            <Input
              value={checkIn}
              onChange={(e) => setCheckIn(e.target.value)}
              placeholder="15:00"
            />
          </Field>
          <Field label="Départ" required hint="HH:MM">
            <Input
              value={checkOut}
              onChange={(e) => setCheckOut(e.target.value)}
              placeholder="11:00"
            />
          </Field>
          {mode === "edit" && (
            <Field label="Statut" required>
              <Select
                value={status}
                onChange={(e) =>
                  setStatus(e.target.value as EstablishmentStatus)
                }
              >
                {STATUSES.map((s) => (
                  <option key={s} value={s}>
                    {STATUS_LABEL[s]}
                  </option>
                ))}
              </Select>
            </Field>
          )}
        </div>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={mutation.isPending}>
            {mode === "create" ? "Créer" : "Enregistrer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}
