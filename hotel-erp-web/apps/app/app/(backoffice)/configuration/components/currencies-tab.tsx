"use client";

import * as React from "react";
import {
  Plus,
  Trash2,
  Pencil,
  X,
  CircleDollarSign,
} from "lucide-react";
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
  Switch,
  PageError,
  ConfirmDialog,
} from "@/presentation/primitives";
import { Tooltip } from "@/presentation/primitives/tooltip";
import {
  useCurrencyList,
  useUpsertCurrency,
  useDeleteCurrency,
} from "@/features/configuration/hooks";
import type { Currency } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { CURRENCY_STATUS_LABELS } from "@/presentation/status/status-labels";

export function CurrenciesTab() {
  const { data, isLoading, error } = useCurrencyList();
  const del = useDeleteCurrency();
  const [editing, setEditing] = React.useState<Currency | null>(null);
  const [open, setOpen] = React.useState(false);
  const [deleting, setDeleting] = React.useState<Currency | null>(null);

  const items = data?.data ?? [];

  return (
    <Card>
      <CardContent className="p-6">
        <div className="mb-4 flex items-center gap-2">
          <h3 className="font-display text-xl text-ink-900">Devises</h3>
          <Tooltip description="Catalogue des devises acceptées. La devise de base (is_base) sert au reporting consolidé. Chaque devise a son propre nombre de décimales et son incrément d'arrondi (D-027, D-032).">
            <span
              className="inline-flex h-5 w-5 cursor-help items-center justify-center rounded-full bg-ink-100 text-[11px] font-normal text-ink-600"
              aria-label="À propos de « Devises »"
            >
              ?
            </span>
          </Tooltip>
        </div>
        {isLoading && <PageSpinner />}
        {error && <PageError kind="load" description={friendlyApiMessage(error)} />}

        {isLoading && <PageSpinner />}
        {error && (
          <PageError kind="load" description={friendlyApiMessage(error)} />
        )}
        {!isLoading && items.length === 0 && (
          <EmptyState
            icon={<CircleDollarSign className="h-6 w-6" />}
            title="Aucune devise"
            description="Ajoutez une devise pour commencer."
          />
        )}
        {!isLoading && items.length > 0 && (
          <table className="mt-6 w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Code
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Nom
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Symbole
                </th>
                <th className="px-3 py-2 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Taux
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Statut
                </th>
                <th className="px-3 py-2 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {items.map((c) => (
                <tr key={c.id}>
                  <td className="px-3 py-3 font-mono text-xs uppercase text-ink-900">
                    {c.code}
                  </td>
                  <td className="px-3 py-3 text-sm text-ink-700">{c.name}</td>
                  <td className="px-3 py-3 font-mono text-base text-ink-700">
                    {c.symbol}
                  </td>
                  <td className="px-3 py-3 text-right font-mono text-xs tabular-nums text-ink-700">
                    1 = {c.exchange_rate_to_base} {c.base_currency ?? "—"}
                  </td>
                  <td className="px-3 py-3">
                    {c.is_base ? (
                      <Badge variant="gold">Base</Badge>
                    ) : c.status === "active" ? (
                      <Badge variant="success">Active</Badge>
                    ) : (
                      <Badge variant="muted">{CURRENCY_STATUS_LABELS[c.status] ?? c.status}</Badge>
                    )}
                  </td>
                  <td className="px-3 py-3">
                    <div className="flex items-center justify-end gap-2">
                      <Button
                        variant="ghost"
                        size="sm"
                        leftIcon={<Pencil className="h-3 w-3" />}
                        onClick={() => {
                          setEditing(c);
                          setOpen(true);
                        }}
                      >
                        Modifier
                      </Button>
                      <Button
                        variant="ghost"
                        size="sm"
                        leftIcon={<Trash2 className="h-3 w-3" />}
                        onClick={() => setDeleting(c)}
                        disabled={c.is_base}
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

      <CurrencySheet open={open} editing={editing} onClose={() => setOpen(false)} />

      <ConfirmDialog
        open={!!deleting}
        title="Supprimer cette devise ?"
        description={`« ${deleting?.code ?? ""} » sera retirée. Les factures existantes restent dans leur devise d'origine.`}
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

function CurrencySheet({
  open,
  editing,
  onClose,
}: {
  open: boolean;
  editing: Currency | null;
  onClose: () => void;
}) {
  const upsert = useUpsertCurrency();
  const [code, setCode] = React.useState("");
  const [name, setName] = React.useState("");
  const [symbol, setSymbol] = React.useState("€");
  const [decimalPlaces, setDecimalPlaces] = React.useState("2");
  const [exchangeRate, setExchangeRate] = React.useState("1.0000");
  const [isBase, setIsBase] = React.useState(false);

  React.useEffect(() => {
    if (open) {
      setCode(editing?.code ?? "");
      setName(editing?.name ?? "");
      setSymbol(editing?.symbol ?? "€");
      setDecimalPlaces(String(editing?.decimal_places ?? 2));
      setExchangeRate(editing?.exchange_rate_to_base ?? "1.0000");
      setIsBase(editing?.is_base ?? false);
    }
  }, [open, editing]);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    upsert.mutate(
      {
        id: editing?.id,
        input: {
          code: code.trim().toUpperCase(),
          name: name.trim(),
          symbol: symbol.trim(),
          decimal_places: Number(decimalPlaces),
          exchange_rate_to_base: exchangeRate,
          is_base: isBase,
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
      title={editing ? `Devise ${editing.code}` : "Nouvelle devise"}
    >
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <div className="grid grid-cols-3 gap-4">
          <Field
            label="Code ISO"
            required
            tooltip="Code ISO 4217 à 3 lettres (EUR, USD, XAF, …). Verrouillé en modification (clé de référence)."
          >
            <Input
              value={code}
              onChange={(e) => setCode(e.target.value.toUpperCase())}
              placeholder="EUR"
              maxLength={3}
              disabled={!!editing}
            />
          </Field>
          <Field
            label="Symbole"
            required
            tooltip="Symbole affiché à côté des montants. Exemples : €, $, FCFA, £."
          >
            <Input
              value={symbol}
              onChange={(e) => setSymbol(e.target.value)}
              maxLength={4}
            />
          </Field>
          <Field
            label="Décimales"
            required
            tooltip="Nombre de décimales affichées pour cette devise. Le franc CFA (XAF) utilise 0 décimales — c'est une devise sans sous-unité (D-027)."
          >
            <Input
              type="number"
              min={0}
              max={6}
              value={decimalPlaces}
              onChange={(e) => setDecimalPlaces(e.target.value)}
            />
          </Field>
        </div>
        <Field
          label="Nom"
          required
          tooltip="Nom complet de la devise affiché dans les menus et exports."
        >
          <Input
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="Euro"
          />
        </Field>
        <Field
          label="Taux de change vers la devise de base"
          required
          hint="Décimal(8,4) — ex. 1.0000 (parité) ou 5.4321 (si 1 EUR = 5.43... MAD)"
          tooltip="Combien d'unités de la devise de base valent 1 unité de cette devise. Pour la devise de base, mettre 1.0000."
        >
          <Input
            type="number"
            step="0.0001"
            value={exchangeRate}
            onChange={(e) => setExchangeRate(e.target.value)}
          />
        </Field>
        <div className="flex items-center gap-2 text-sm">
          <Switch checked={isBase} onChange={setIsBase} />
          <span>Désigner cette devise comme devise de base (is_base)</span>
        </div>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" leftIcon={<X className="h-4 w-4" />} onClick={onClose}>
            Annuler
          </Button>
          <Button
            type="submit"
            variant="primary"
            isLoading={upsert.isPending}
          >
            {editing ? "Enregistrer" : "Créer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}
