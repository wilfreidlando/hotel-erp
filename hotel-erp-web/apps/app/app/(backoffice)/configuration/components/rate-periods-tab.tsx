"use client";

import * as React from "react";
import { Plus, Trash2, Pencil, X, CalendarRange } from "lucide-react";
import {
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
  PageError,
  ConfirmDialog,
} from "@/presentation/primitives";
import { Tooltip } from "@/presentation/primitives/tooltip";
import {
  useRatePeriodList,
  useUpsertRatePeriod,
  useDeleteRatePeriod,
} from "@/features/configuration/hooks";
import type { RatePeriod, RatePeriodSeason } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";

const SEASONS: RatePeriodSeason[] = [
  "high",
  "low",
  "shoulder",
  "event",
  "holiday",
];

const SEASON_LABEL: Record<RatePeriodSeason, string> = {
  high: "Haute",
  low: "Basse",
  shoulder: "Médiane",
  event: "Événement",
  holiday: "Férié",
};

const SEASON_VARIANT: Record<
  RatePeriodSeason,
  "success" | "info" | "warning" | "gold" | "muted"
> = {
  high: "success",
  low: "info",
  shoulder: "warning",
  event: "gold",
  holiday: "muted",
};

export function RatePeriodsTab() {
  const { data, isLoading, error } = useRatePeriodList();
  const del = useDeleteRatePeriod();
  const [editing, setEditing] = React.useState<RatePeriod | null>(null);
  const [open, setOpen] = React.useState(false);
  const [deleting, setDeleting] = React.useState<RatePeriod | null>(null);

  const items = data?.data ?? [];

  return (
    <Card>
      <CardContent className="p-6">
        <div className="mb-4 flex items-center justify-between">
          <div className="flex items-center gap-2">
            <h3 className="font-display text-xl text-ink-900">
              Saisons tarifaires
            </h3>
            <Tooltip description="Périodes de l'année utilisées comme base du Revenue Management (Module 8). Chaque plage applique un pourcentage sur la grille tarifaire. Le seeder pose une saison Haute par défaut — l'opérateur ajoute les siennes.">
              <span
                className="inline-flex h-5 w-5 cursor-help items-center justify-center rounded-full bg-ink-100 text-[11px] font-normal text-ink-600"
                aria-label="À propos de « Saisons tarifaires »"
              >
                ?
              </span>
            </Tooltip>
          </div>
          <Button
            variant="outline"
            size="sm"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => {
              setEditing(null);
              setOpen(true);
            }}
          >
            Nouvelle saison
          </Button>
        </div>

        {isLoading && <PageSpinner />}
        {error && (
          <PageError kind="load" description={friendlyApiMessage(error)} />
        )}
        {!isLoading && items.length === 0 && (
          <EmptyState
            icon={<CalendarRange className="h-6 w-6" />}
            title="Aucune saison"
            description="Définissez vos premières plages de dates."
          />
        )}
        {!isLoading && items.length > 0 && (
          <table className="mt-6 w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Nom
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Saison
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Période
                </th>
                <th className="px-3 py-2 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Ajustement
                </th>
                <th className="px-3 py-2 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {items.map((p) => (
                <tr key={p.id}>
                  <td className="px-3 py-3 text-sm text-ink-900">{p.name}</td>
                  <td className="px-3 py-3">
                    <Badge variant={SEASON_VARIANT[p.season]}>
                      {SEASON_LABEL[p.season]}
                    </Badge>
                  </td>
                  <td className="px-3 py-3 font-mono text-xs text-ink-700">
                    {p.start_date ?? "—"} → {p.end_date ?? "—"}
                  </td>
                  <td className="px-3 py-3 text-right font-mono text-sm text-ink-700 tabular-nums">
                    {Number(p.adjustment_percent) >= 0 ? "+" : ""}
                    {Number(p.adjustment_percent).toFixed(2)} %
                  </td>
                  <td className="px-3 py-3 text-right">
                    <div className="flex items-center justify-end gap-2">
                      <Button
                        variant="ghost"
                        size="sm"
                        leftIcon={<Pencil className="h-3 w-3" />}
                        onClick={() => {
                          setEditing(p);
                          setOpen(true);
                        }}
                      >
                        Modifier
                      </Button>
                      <Button
                        variant="ghost"
                        size="sm"
                        leftIcon={<Trash2 className="h-3 w-3" />}
                        onClick={() => setDeleting(p)}
                      >
                        Supprimer
                      </Button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </CardContent>

      <RatePeriodSheet
        open={open}
        editing={editing}
        onClose={() => setOpen(false)}
      />

      <ConfirmDialog
        open={!!deleting}
        title="Supprimer cette saison ?"
        description={`« ${deleting?.name ?? ""} » sera retirée. Les tarifs restent calculables sur les autres périodes.`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending}
        onConfirm={() => {
          if (deleting) del.mutate(deleting.id);
          setDeleting(null);
        }}
        onClose={() => setDeleting(null)}
      />
    </Card>
  );
}

function RatePeriodSheet({
  open,
  editing,
  onClose,
}: {
  open: boolean;
  editing: RatePeriod | null;
  onClose: () => void;
}) {
  const upsert = useUpsertRatePeriod();
  const [name, setName] = React.useState("");
  const [code, setCode] = React.useState("");
  const [season, setSeason] = React.useState<RatePeriodSeason>("high");
  const [startDate, setStartDate] = React.useState("");
  const [endDate, setEndDate] = React.useState("");
  const [adjustment, setAdjustment] = React.useState("0.00");
  const [priority, setPriority] = React.useState("0");

  React.useEffect(() => {
    if (open) {
      setName(editing?.name ?? "");
      setCode(editing?.code ?? "");
      setSeason(editing?.season ?? "high");
      setStartDate(editing?.start_date ?? "");
      setEndDate(editing?.end_date ?? "");
      setAdjustment(editing?.adjustment_percent ?? "0.00");
      setPriority(String(editing?.priority ?? 0));
    }
  }, [open, editing]);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    upsert.mutate(
      {
        id: editing?.id,
        input: {
          name: name.trim(),
          code: code.trim().toUpperCase(),
          season,
          start_date: startDate || null,
          end_date: endDate || null,
          adjustment_percent: adjustment,
          priority: Number(priority),
        },
      },
      { onSuccess: onClose },
    );
  };

  if (!open) return null;

  return (
    <Modal size="lg"
      open
      onClose={onClose}
      title={editing ? `Saison ${editing.name}` : "Nouvelle saison"}
    >
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <div className="grid grid-cols-2 gap-4">
          <Field label="Nom" required>
            <Input
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder="Haute saison été"
            />
          </Field>
          <Field label="Code" required>
            <Input
              value={code}
              onChange={(e) => setCode(e.target.value.toUpperCase())}
              placeholder="HIGH_SUMMER"
              disabled={!!editing}
            />
          </Field>
        </div>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Date de début (AAAA-MM-JJ)" required>
            <Input
              type="date"
              value={startDate}
              onChange={(e) => setStartDate(e.target.value)}
            />
          </Field>
          <Field label="Date de fin (AAAA-MM-JJ)" required>
            <Input
              type="date"
              value={endDate}
              onChange={(e) => setEndDate(e.target.value)}
            />
          </Field>
        </div>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Type de saison" required>
            <Select
              value={season}
              onChange={(e) => setSeason(e.target.value as RatePeriodSeason)}
            >
              {SEASONS.map((s) => (
                <option key={s} value={s}>
                  {SEASON_LABEL[s]}
                </option>
              ))}
            </Select>
          </Field>
          <Field
            label="Ajustement (%)"
            required
            tooltip="Signé. +20 = +20 % sur la grille, -10 = -10 %."
          >
            <Input
              type="number"
              step="0.01"
              value={adjustment}
              onChange={(e) => setAdjustment(e.target.value)}
            />
          </Field>
        </div>
        <Field
          label="Priorité"
          tooltip="En cas de chevauchement, la valeur la plus haute gagne."
        >
          <Input
            type="number"
            value={priority}
            onChange={(e) => setPriority(e.target.value)}
          />
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button
            type="button"
            variant="outline"
            leftIcon={<X className="h-4 w-4" />}
            onClick={onClose}
          >
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={upsert.isPending}>
            {editing ? "Enregistrer" : "Créer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}
