"use client";

import * as React from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { usePaymentMethods } from "@/features/configuration/hooks";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  PageHeader, Breadcrumbs, Button, Badge, StatusBadge, Input,
  Skeleton, SkeletonText, EmptyState, Tooltip, Modal as UIModal, Field,
  useToast,
} from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { BrandMark } from "@/presentation/branding/brand-mark";
import {
  formatCurrency, formatDateTime,
  POS_LINE_STATUS_LABELS, posLineStatusVariant,
} from "@/presentation/formatters";
import {
  POS_SALE_STATUS_LABEL,
  POS_SALE_STATUS_VARIANT,
} from "@/presentation/status/status-registry";
import {
  Plus, Send, Trash2, CreditCard, Receipt, ArrowLeftRight,
  Split, ChefHat, GlassWater, X, AlertCircle, ArrowRight,
  Percent,
} from "lucide-react";
import type { UUID } from "@hotel-erp/domain-types";
import { useT } from "@/i18n/i18n";

/**
 * Detailed sale view (multivente) — the working screen of a server.
 *
 * Lifecycle:
 *   - Lines are added via the catalog (modale).
 *   - Sending a line dispatches it to the right KDS based on its
 *     `station` (KITCHEN → cuisine, BAR → bar).
 *   - The sale is settled at the table (cash) or transferred to the
 *     guest's folio (room charge).
 *   - Split-bill is supported: lines can be moved to a sub-sale.
 */
export function SaleDetailPage() {
  const params = useParams<{ id: string }>();
  const saleId = params?.id as UUID;
  const router = useRouter();
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();

  const sale = useQuery({
    queryKey: ["pos-sale", saleId],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.pos.getSale(saleId);
      return res.data;
    },
    enabled: !!session && !!saleId,
    refetchInterval: 30_000, // F4-T5 — fallback; primary updates via Reverb (pos.sale.line.*)
  });

  const items = useQuery({
    queryKey: ["pos-items", sale.data?.establishment_id],
    queryFn: async () => {
      if (!sale.data) return [];
      const client = createApiClient({ session });
      const res = await client.pos.listItems({ establishment_id: sale.data.establishment_id });
      return res.data;
    },
    enabled: !!session && !!sale,
  });

  const [search, setSearch] = React.useState("");
  const [showAddLine, setShowAddLine] = React.useState(false);
  const [showSettle, setShowSettle] = React.useState(false);
  const [showSplit, setShowSplit] = React.useState(false);
  const [showAdjustment, setShowAdjustment] = React.useState(false);

  const addLine = useMutation({
    mutationFn: async (input: { item_id: string; quantity: number }) => {
      const client = createApiClient({ session });
      await client.pos.addLine({ sale_id: saleId, item_id: input.item_id, quantity: input.quantity });
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["pos-sale", saleId] });
      qc.invalidateQueries({ queryKey: ["restaurant-open-sales"] });
      qc.invalidateQueries({ queryKey: ["kds"] });
    },
  });

  const voidLine = useMutation({
    mutationFn: async (lineId: string) => {
      const client = createApiClient({ session });
      await client.pos.voidLine(lineId, "Annulé par serveur");
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ["pos-sale", saleId] }),
  });

  const sendAllToKitchen = useMutation({
    mutationFn: async () => {
      if (!sale.data) return;
      const client = createApiClient({ session });
      const draftLines = sale.data.lines.filter(
        (l) => l.status === "draft",
      );
      // Sprint A3 — HOTFIX-CHECKLIST.md#c3.3. The backend exposes only
      // the per-line endpoint; we iterate over drafts and call the
      // single-line API. The legacy bulk endpoint 404'd.
      await client.pos.sendAllLinesToKitchen(saleId, draftLines);
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ["pos-sale", saleId] }),
  });

  // Sprint A3 — HOTFIX-CHECKLIST.md#c3.2. Align with the 7 backend methods.
  const settle = useMutation({
    mutationFn: async (
      payments: Array<{
        method: "CASH" | "CARD" | "BANK_TRANSFER" | "CHECK" | "CITY_LEDGER" | "VOUCHER" | "ONLINE_GATEWAY";
        amount: string;
        provider_reference?: string;
      }>,
    ) => {
      const client = createApiClient({ session });
      await client.pos.settleSale({ sale_id: saleId, payments });
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["pos-sale", saleId] });
      qc.invalidateQueries({ queryKey: ["kds"] });
      router.push("/pos/restaurant");
    },
  });

  const transferToFolio = useMutation({
    mutationFn: async () => {
      const client = createApiClient({ session });
      await client.pos.transferSaleToFolio(saleId);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["pos-sale", saleId] });
      qc.invalidateQueries({ queryKey: ["kds"] });
      router.push("/pos/restaurant");
    },
  });

  const applyAdjustment = useMutation({
    mutationFn: async (input: {
      sale_id: UUID;
      kind: "DISCOUNT" | "COMP" | "GRATUITY" | "TIP";
      amount: number;
      reason?: string;
      requested_by_user_id: UUID;
    }) => {
      const client = createApiClient({ session });
      // The api-client surface for applyAdjustment may be absent in
      // older versions — fall back to a raw fetch if needed. Today
      // the wrapper exists (pos.applyAdjustment) — see api-client.
      await client.pos.applyAdjustment(input);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["pos-sale", saleId] });
      toast.success("Ajustement appliqué.");
    },
    onError: (e: Error) => toast.error(friendlyApiMessage(e, "l'ajustement")),
  });

  if (sale.isLoading) {
    return (
      <main className="mx-auto max-w-7xl space-y-6 p-6 lg:p-8">
        <div className="space-y-2">
          <Skeleton variant="text" width="20%" />
          <Skeleton variant="block" height="3rem" />
        </div>
        <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
          {Array.from({ length: 3 }, (_, i) => (
            <Skeleton key={i} variant="block" height="6rem" />
          ))}
        </div>
        <SkeletonText lines={6} />
      </main>
    );
  }
  if (!sale.data) {
    return (
      <main className="mx-auto max-w-3xl p-6 lg:p-8">
        <EmptyState
          title="Vente introuvable"
          description="Cette vente a peut-être été annulée ou transférée."
        />
      </main>
    );
  }

  const s = sale.data;
  const kitchenLines = s.lines.filter((l) => l.station === "KITCHEN");
  const barLines = s.lines.filter((l) => l.station === "BAR");
  const draftLines = s.lines.filter((l) => l.status === "draft");
  const isClosed = s.status === "paid" || s.status === "cancelled" || s.status === "transferred_to_folio";

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Point de vente", href: "/pos" },
          { label: "Restaurant", href: "/pos/restaurant" },
          { label: s.number },
        ]}
        className="mb-3"
      />

      <header className="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div className="flex items-center gap-4">
          <BrandMark size="md" />
          <div>
            <p className="font-mono text-sm text-ink-500">{s.number}</p>
            <h1 className="font-display text-3xl text-ink-900">
              {s.guest_name ?? (s.table_id ? `Table ${s.table_id.slice(0, 4)}` : "Vente à emporter")}
            </h1>
            <p className="text-sm text-ink-500">
              {s.covers} couvert{s.covers > 1 ? "s" : ""} · ouverte {formatDateTime(s.opened_at)}
            </p>
          </div>
        </div>
        <div className="flex flex-col items-end gap-2">
          <p className="font-display text-3xl text-ink-900">
            {formatCurrency(s.total, s.currency)}
          </p>
          <StatusBadge
            label={POS_SALE_STATUS_LABEL[s.status]}
            variant={POS_SALE_STATUS_VARIANT[s.status]}
            dot
          />
        </div>
      </header>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {/* Articles */}
        <div className="lg:col-span-2 space-y-6">
          {/* Lignes à envoyer */}
          {draftLines.length > 0 && (
            <Card variant="gold">
              <CardHeader className="flex flex-row items-center justify-between">
                <div>
                  <CardTitle>Articles non envoyés ({draftLines.length})</CardTitle>
                  <CardDescription>
                    Envoyez-les à la cuisine / au bar pour déclencher la préparation.
                  </CardDescription>
                </div>
                <Button onClick={() => sendAllToKitchen.mutate()} disabled={sendAllToKitchen.isPending}>
                  <Send className="mr-2 h-4 w-4" />
                  Tout envoyer
                </Button>
              </CardHeader>
              <CardContent>
                <ul className="divide-y divide-ink-100">
                  {draftLines.map((line) => (
                    <li
                      key={line.id}
                      className="flex items-center justify-between py-2.5"
                    >
                      <div className="flex items-center gap-3">
                        <div className="rounded-md bg-canvas-subtle p-2">
                          {line.station === "BAR" ? (
                            <GlassWater className="h-4 w-4" />
                          ) : (
                            <ChefHat className="h-4 w-4" />
                          )}
                        </div>
                        <div>
                          <p className="font-medium text-ink-900">{line.item_name}</p>
                          <p className="text-xs text-ink-500">
                            x{line.quantity} · {formatCurrency(line.unit_price, s.currency)} l'unité
                          </p>
                        </div>
                      </div>
                      <div className="flex items-center gap-3">
                        <span className="font-medium text-ink-900">
                          {formatCurrency(line.amount, s.currency)}
                        </span>
                        <button
                          type="button"
                          onClick={() => voidLine.mutate(line.id)}
                          className="rounded p-1.5 text-ruby-700 hover:bg-ruby-50"
                          title="Annuler l'article"
                        >
                          <Trash2 className="h-4 w-4" />
                        </button>
                      </div>
                    </li>
                  ))}
                </ul>
              </CardContent>
            </Card>
          )}

          {/* Cuisine */}
          {kitchenLines.length > 0 && (
            <Card>
              <CardHeader>
                <CardTitle className="flex items-center gap-2">
                  <ChefHat className="h-5 w-5 text-ink-500" />
                  Cuisine
                </CardTitle>
                <CardDescription>
                  Plats envoyés en cuisine. Préparation en cours.
                </CardDescription>
              </CardHeader>
              <CardContent>
                <ul className="divide-y divide-ink-100">
                  {kitchenLines.map((line) => (
                    <SaleLineRow key={line.id} line={line} currency={s.currency} onVoid={() => voidLine.mutate(line.id)} />
                  ))}
                </ul>
              </CardContent>
            </Card>
          )}

          {/* Bar */}
          {barLines.length > 0 && (
            <Card>
              <CardHeader>
                <CardTitle className="flex items-center gap-2">
                  <GlassWater className="h-5 w-5 text-ink-500" />
                  Bar
                </CardTitle>
                <CardDescription>
                  Boissons envoyées au bar.
                </CardDescription>
              </CardHeader>
              <CardContent>
                <ul className="divide-y divide-ink-100">
                  {barLines.map((line) => (
                    <SaleLineRow key={line.id} line={line} currency={s.currency} onVoid={() => voidLine.mutate(line.id)} />
                  ))}
                </ul>
              </CardContent>
            </Card>
          )}

          {s.lines.length === 0 && (
            <Card>
              <CardContent>
                <div className="flex flex-col items-center gap-3 py-12">
                  <Plus className="h-8 w-8 text-ink-300" />
                  <p className="font-medium text-ink-900">Aucun article</p>
                  <p className="text-sm text-ink-500">
                    Ajoutez des articles depuis le catalogue.
                  </p>
                  <Button onClick={() => setShowAddLine(true)} className="mt-2">
                    <Plus className="mr-2 h-4 w-4" />
                    Ajouter un article
                  </Button>
                </div>
              </CardContent>
            </Card>
          )}
        </div>

        {/* Panneau d'actions */}
        <div className="space-y-4">
          {!isClosed && (
            <Card>
              <CardHeader>
                <CardTitle>Actions</CardTitle>
              </CardHeader>
              <CardContent>
                <div className="flex flex-col gap-2">
                  <Tooltip description="Ajoute un article du catalogue à cette vente (plat, boisson, …).">
                    <Button onClick={() => setShowAddLine(true)} variant="primary">
                      <Plus className="mr-2 h-4 w-4" />
                      Ajouter un article
                    </Button>
                  </Tooltip>
                  {draftLines.length > 0 && (
                    <Tooltip description="Envoie les articles en attente en cuisine et au bar. Le statut de chaque ligne passe en préparation.">
                      <Button onClick={() => sendAllToKitchen.mutate()} variant="outline">
                        <Send className="mr-2 h-4 w-4" />
                        Envoyer en cuisine/bar
                      </Button>
                    </Tooltip>
                  )}
                  <Tooltip description="Applique une remise, une gratuité (offert), un service ou un pourboire sur la vente. Au-delà du seuil de l'établissement, un manager doit valider.">
                    <Button onClick={() => setShowAdjustment(true)} variant="outline">
                      <Percent className="mr-2 h-4 w-4" />
                      Remise / gratuité
                    </Button>
                  </Tooltip>
                  {s.lines.length > 1 && (
                    <Tooltip description="Scinde la note entre plusieurs additions (paiement séparé entre convives).">
                      <Button onClick={() => setShowSplit(true)} variant="outline">
                        <Split className="mr-2 h-4 w-4" />
                        Split-bill
                      </Button>
                    </Tooltip>
                  )}
                  {s.folio_id && (
                    <Tooltip description="Transfère la vente sur la note du client résident. La note du client est débitée, la session de caisse ne l'est pas.">
                      <Button onClick={() => transferToFolio.mutate()} variant="outline">
                        <Receipt className="mr-2 h-4 w-4" />
                        Sur le folio
                      </Button>
                    </Tooltip>
                  )}
                  <Tooltip description="Encaisse la vente : sélectionnez le moyen de paiement (configuré dans Configuration), validez.">
                    <Button
                      onClick={() => setShowSettle(true)}
                      variant="primary"
                      disabled={s.lines.length === 0}
                    >
                      <CreditCard className="mr-2 h-4 w-4" />
                      Encaisser
                    </Button>
                  </Tooltip>
                </div>
              </CardContent>
            </Card>
          )}

          {isClosed && (
            <Card>
              <CardContent>
                <div className="flex flex-col items-center gap-2 py-6 text-center">
                  <p className="font-medium text-ink-900">Vente clôturée</p>
                  <p className="text-xs text-ink-500">
                    Cette vente ne peut plus être modifiée.
                  </p>
                  <Link href="/pos/restaurant">
                    <Button variant="outline" className="mt-2">
                      Retour au plan de salle
                    </Button>
                  </Link>
                </div>
              </CardContent>
            </Card>
          )}

          <Card variant="flat">
            <CardHeader>
              <CardTitle className="text-sm">Récapitulatif</CardTitle>
            </CardHeader>
            <CardContent>
              <dl className="space-y-2 text-sm">
                <Row label="Sous-total" value={formatCurrency(s.subtotal, s.currency)} />
                <Row label="TVA" value={formatCurrency(s.tax_total, s.currency)} />
                {Number(s.discount_amount) > 0 && (
                  <Row
                    label="Remise"
                    value={`- ${formatCurrency(s.discount_amount, s.currency)}`}
                    variant="muted"
                  />
                )}
                {Number(s.gratuity_amount) > 0 && (
                  <Row label="Service" value={formatCurrency(s.gratuity_amount, s.currency)} />
                )}
                {Number(s.tip_amount) > 0 && (
                  <Row label="Pourboire" value={formatCurrency(s.tip_amount, s.currency)} />
                )}
                <div className="border-t border-ink-200 pt-2">
                  <Row
                    label="Total"
                    value={formatCurrency(s.total, s.currency)}
                    bold
                  />
                </div>
                <Row
                  label="Payé"
                  value={formatCurrency(s.paid_amount, s.currency)}
                  variant="muted"
                />
                <Row
                  label="Reste dû"
                  value={formatCurrency(s.balance, s.currency)}
                  variant={Number(s.balance) > 0 ? "danger" : "success"}
                  bold
                />
              </dl>
            </CardContent>
          </Card>
        </div>
      </div>

      {/* Modal Ajouter un article */}
      {showAddLine && (
        <AddLineModal
          items={items.data ?? []}
          currency={s.currency}
          onClose={() => setShowAddLine(false)}
          onAdd={(itemId, qty) => {
            addLine.mutate({ item_id: itemId, quantity: qty });
            setShowAddLine(false);
          }}
        />
      )}

      {/* Modal Encaissement */}
      {showSettle && (
        <SettleModal
          balance={s.balance}
          currency={s.currency}
          onClose={() => setShowSettle(false)}
          onSettle={(payments) => {
            // SettleModal emits dynamic codes from M6
            // `payment_methods`. The mutation's typed union still
            // uses the legacy enum — `as never` widens the value
            // type until the api-client types are updated.
            settle.mutate(payments as never);
            setShowSettle(false);
          }}
        />
      )}

      {showAdjustment && (
        <AdjustmentModal
          sale={s}
          onClose={() => setShowAdjustment(false)}
          onApply={(payload) => {
            applyAdjustment.mutate(payload as never);
            setShowAdjustment(false);
          }}
          busy={applyAdjustment.isPending}
        />
      )}

      {showSplit && (
        <SplitModal
          sale={s}
          onClose={() => setShowSplit(false)}
          onSplit={(splits) => {
            const client = createApiClient({ session });
            client.pos.splitBill
              ? client.pos.splitBill({ sale_id: saleId, splits })
              : Promise.resolve();
            setShowSplit(false);
            qc.invalidateQueries({ queryKey: ["pos-sale", saleId] });
          }}
        />
      )}
    </main>
  );
}

function Row({
  label,
  value,
  variant = "default",
  bold,
}: {
  label: string;
  value: string;
  variant?: "default" | "muted" | "danger" | "success";
  bold?: boolean;
}) {
  const color =
    variant === "muted"
      ? "text-ink-500"
      : variant === "danger"
      ? "text-ruby-700"
      : variant === "success"
      ? "text-emerald-700"
      : "text-ink-900";
  return (
    <div className="flex items-center justify-between">
      <dt className="text-ink-500">{label}</dt>
      <dd className={`${color} ${bold ? "font-medium" : ""}`}>{value}</dd>
    </div>
  );
}

function SaleLineRow({
  line,
  currency,
  onVoid,
}: {
  line: { id: string; item_name: string; quantity: number; amount: string; status: string };
  currency: string;
  onVoid: () => void;
}) {
  return (
    <li className="flex items-center justify-between py-2.5">
      <div>
        <p className="font-medium text-ink-900">{line.item_name}</p>
        <div className="mt-1 flex items-center gap-2 text-xs">
          <span className="text-ink-500">x{line.quantity}</span>
          <StatusBadge
            label={POS_LINE_STATUS_LABELS[line.status] ?? line.status}
            variant={posLineStatusVariant(line.status)}
          />
        </div>
      </div>
      <div className="flex items-center gap-3">
        <span className="font-medium text-ink-900">
          {formatCurrency(line.amount, currency)}
        </span>
        {line.status !== "served" && line.status !== "voided" && (
          <button
            type="button"
            onClick={onVoid}
            className="rounded p-1.5 text-ruby-700 hover:bg-ruby-50"
            title="Annuler"
          >
            <Trash2 className="h-4 w-4" />
          </button>
        )}
      </div>
    </li>
  );
}

function AddLineModal({
  items,
  currency,
  onClose,
  onAdd,
}: {
  items: Array<{
    id: string;
    name: string;
    sku: string;
    price: string;
    station: string;
    kind: string;
    allergens: string[];
    description: string | null;
  }>;
  currency: string;
  onClose: () => void;
  onAdd: (itemId: string, quantity: number) => void;
}) {
  const [search, setSearch] = React.useState("");
  const [selected, setSelected] = React.useState<string>("");
  const [quantity, setQuantity] = React.useState(1);
  // "ALL" | "DISH" | "DRINK" | "OTHER" — quick category filter (M19-UX).
  const [kindFilter, setKindFilter] = React.useState<"ALL" | "DISH" | "DRINK" | "OTHER">("ALL");

  const filtered = items.filter((i) => {
    if (kindFilter !== "ALL" && i.kind !== kindFilter) return false;
    if (search) {
      const q = search.toLowerCase();
      if (! i.name.toLowerCase().includes(q) && ! i.sku.toLowerCase().includes(q)) return false;
    }
    return true;
  });

  return (
    <Modal title="Ajouter un article" onClose={onClose}>
      <Input
        placeholder="Rechercher par nom ou code article"
        value={search}
        onChange={(e) => setSearch(e.target.value)}
        className="mb-3"
      />

      {/* Category chips — quick filter, replaces the old single-list. */}
      <div className="mb-3 flex items-center gap-2">
        {(
          [
            { value: "ALL", label: "Tout" },
            { value: "DISH", label: "Cuisine" },
            { value: "DRINK", label: "Bar" },
            { value: "OTHER", label: "Autres" },
          ] as const
        ).map((opt) => (
          <button
            key={opt.value}
            type="button"
            onClick={() => setKindFilter(opt.value)}
            className={`rounded-full border px-3 py-1 text-xs font-medium transition-colors ${
              kindFilter === opt.value
                ? "border-gold-500 bg-gold-50 text-ink-900"
                : "border-ink-200 text-ink-700 hover:bg-canvas-subtle"
            }`}
          >
            {opt.label}
          </button>
        ))}
      </div>

      {/* Mini-cards — photo placeholder + badges (station, allergènes),
          SKU visible, prix en évidence. Le serveur clique pour
          sélectionner puis confirme avec le bouton Ajouter. */}
      <div className="grid max-h-80 grid-cols-1 gap-2 overflow-y-auto sm:grid-cols-2">
        {filtered.slice(0, 30).map((it) => (
          <button
            key={it.id}
            type="button"
            onClick={() => setSelected(it.id)}
            className={`flex items-start gap-3 rounded-md border p-3 text-left transition-all ${
              selected === it.id
                ? "border-gold-500 bg-gold-50 ring-2 ring-gold-300"
                : "border-ink-200 bg-canvas hover:border-ink-300 hover:bg-canvas-subtle"
            }`}
          >
            {/* Placeholder photo — colored tile based on station/kind. Real
                images land in a follow-up series (no `image_url` column
                on pos_items yet). */}
            <div
              className={`flex h-12 w-12 shrink-0 items-center justify-center rounded-md text-xs font-bold uppercase ${
                it.station === "BAR" || it.station === "BARISTA"
                  ? "bg-gold-100 text-gold-700"
                  : it.kind === "DRINK"
                    ? "bg-amber-100 text-amber-700"
                    : "bg-emerald-100 text-emerald-700"
              }`}
              aria-hidden
            >
              {it.station === "BAR" || it.station === "BARISTA" ? "BAR" : "CUI"}
            </div>
            <div className="min-w-0 flex-1">
              <div className="flex items-baseline justify-between gap-2">
                <p className="truncate font-medium text-ink-900">{it.name}</p>
                <span className="shrink-0 font-mono text-sm tabular-nums text-gold-700">
                  {formatCurrency(it.price, currency)}
                </span>
              </div>
              <div className="mt-1 flex items-center gap-1.5 text-[10px] text-ink-500">
                <span className="rounded bg-canvas-subtle px-1.5 py-0.5 font-mono">{it.sku}</span>
                <span>·</span>
                <span>
                  {it.station === "BAR" || it.station === "BARISTA" ? "Bar" : "Cuisine"} · {it.kind}
                </span>
              </div>
              {it.allergens.length > 0 && (
                <div className="mt-1.5 flex flex-wrap gap-1">
                  {it.allergens.slice(0, 3).map((a) => (
                    <span
                      key={a}
                      className="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-medium text-amber-700"
                      title={`Allergène: ${a}`}
                    >
                      {a}
                    </span>
                  ))}
                  {it.allergens.length > 3 && (
                    <span className="text-[10px] text-ink-500">
                      +{it.allergens.length - 3}
                    </span>
                  )}
                </div>
              )}
              {it.description && (
                <p className="mt-1 truncate text-[10px] italic text-ink-500">
                  {it.description}
                </p>
              )}
            </div>
          </button>
        ))}
        {filtered.length === 0 && (
          <p className="col-span-full py-8 text-center text-xs italic text-ink-400">
            Aucun article ne correspond à votre recherche.
          </p>
        )}
      </div>
      <div className="mt-4 flex items-center gap-2">
        <label className="text-sm text-ink-700">Quantité</label>
        <Input
          type="number"
          min="1"
          value={quantity}
          onChange={(e) => setQuantity(Number(e.target.value))}
          className="w-20"
        />
        <Button onClick={() => selected && onAdd(selected, quantity)} disabled={!selected} className="ml-auto">
          Ajouter
        </Button>
      </div>
    </Modal>
  );
}

function SettleModal({
  balance,
  currency,
  onClose,
  onSettle,
}: {
  balance: string;
  currency: string;
  onClose: () => void;
  onSettle: (payments: Array<{
    method: string;
    amount: string;
    provider_reference?: string;
  }>) => void;
}) {
  // Settlement (PR #6.1 — ADR-0062 / D-080) — the list of payment
  // methods comes from M6 `payment_methods` (the source of truth),
  // not from a hardcoded enum. Disabling a method in M6 hides the
  // button here; enabling a new one shows it. The default is the
  // `is_default=true` row.
  const { data: methods = [], isLoading } = usePaymentMethods();
  const defaultMethod = methods.find((m) => m.is_default) ?? methods[0];
  const [method, setMethod] = React.useState<string>(defaultMethod?.code ?? "cash");

  // Sync the default if the methods list loads asynchronously after
  // first render.
  React.useEffect(() => {
    if (defaultMethod && method === "cash" && defaultMethod.code !== "cash") {
      setMethod(defaultMethod.code);
    }
  }, [defaultMethod, method]);

  return (
    <Modal title="Encaisser la vente" onClose={onClose}>
      <p className="mb-4 text-sm text-ink-700">
        Montant à encaisser : <strong>{formatCurrency(balance, currency)}</strong>
      </p>
      {isLoading ? (
        <div className="py-4 text-center text-sm text-ink-500">
          Chargement des moyens de paiement…
        </div>
      ) : methods.length === 0 ? (
        // No method configured in M6 — fallback to a single
        // hardcoded "Espèces" pill so the operator can still close
        // the sale. This mirrors the back-end's degraded-mode
        // fallback in `PaymentMethodRule::assertActive()`.
        <div className="grid grid-cols-3 gap-2">
          <button
            type="button"
            onClick={() => setMethod("cash")}
            className={`rounded-md border px-3 py-2 text-sm font-medium ${
              method === "cash"
                ? "border-gold-500 bg-gold-50 text-ink-900"
                : "border-ink-200 text-ink-700"
            }`}
          >
            Espèces
          </button>
        </div>
      ) : (
        <div className="grid grid-cols-3 gap-2">
          {methods.map((m) => (
            <button
              key={m.code}
              type="button"
              onClick={() => setMethod(m.code)}
              className={`rounded-md border px-3 py-2 text-sm font-medium ${
                method === m.code
                  ? "border-gold-500 bg-gold-50 text-ink-900"
                  : "border-ink-200 text-ink-700"
              }`}
            >
              {m.name}
            </button>
          ))}
        </div>
      )}
      <div className="mt-4 flex justify-end gap-2">
        <Button variant="outline" onClick={onClose}>
          Annuler
        </Button>
        <Button onClick={() => onSettle([{ method, amount: balance }])}>
          <CreditCard className="mr-2 h-4 w-4" />
          Valider
        </Button>
      </div>
    </Modal>
  );
}

function SplitModal({
  sale,
  onClose,
  onSplit,
}: {
  sale: { id: string; currency: string; lines: { id: string; item_name: string; amount: string }[] };
  onClose: () => void;
  onSplit: (splits: Array<{ line_ids: string[] }>) => void;
}) {
  const [groups, setGroups] = React.useState<Record<number, string[]>>({ 0: [] });
  const [newGroup, setNewGroup] = React.useState(0);

  return (
    <Modal title="Split-bill" onClose={onClose}>
      <p className="mb-3 text-sm text-ink-700">
        Répartissez les articles entre les convives. Chaque groupe devient
        une sous-vente qui peut être encaissée séparément.
      </p>
      <div className="max-h-80 overflow-y-auto space-y-2">
        {sale.lines.map((line) => (
          <div key={line.id} className="flex items-center justify-between rounded border border-ink-100 p-2">
            <span className="text-sm text-ink-900">
              {line.item_name}{" "}
              <span className="text-xs text-ink-500">({formatCurrency(line.amount, sale.currency)})</span>
            </span>
            <select
              onChange={(e) => {
                const g = Number(e.target.value);
                setGroups((prev) => {
                  const copy: Record<number, string[]> = { ...prev };
                  Object.values(copy).forEach((arr) => {
                    const idx = arr.indexOf(line.id);
                    if (idx >= 0) arr.splice(idx, 1);
                  });
                  if (!copy[g]) copy[g] = [];
                  copy[g].push(line.id);
                  return copy;
                });
              }}
              className="rounded border border-ink-200 px-2 py-1 text-xs"
              defaultValue=""
            >
              <option value="" disabled>
                Groupe
              </option>
              {Object.keys(groups).map((g) => (
                <option key={g} value={g}>
                  Groupe {Number(g) + 1}
                </option>
              ))}
            </select>
          </div>
        ))}
      </div>
      <div className="mt-4 flex justify-end gap-2">
        <Button
          variant="outline"
          onClick={() => {
            setGroups((prev) => {
              const next = newGroup + 1;
              setNewGroup(next);
              return { ...prev, [next]: [] };
            });
          }}
        >
          <Plus className="mr-1 h-3.5 w-3.5" />
          Groupe supplémentaire
        </Button>
        <Button variant="outline" onClick={onClose}>
          Annuler
        </Button>
        <Button
          onClick={() => {
            const splits = Object.values(groups)
              .filter((g) => g.length > 0)
              .map((line_ids) => ({ line_ids }));
            onSplit(splits);
          }}
        >
          <Split className="mr-2 h-4 w-4" />
          Créer les sous-ventes
        </Button>
      </div>
    </Modal>
  );
}

function Modal({
  title,
  onClose,
  children,
}: {
  title: string;
  onClose: () => void;
  children: React.ReactNode;
}) {
  return (
    <div
      role="dialog"
      aria-modal="true"
      className="fixed inset-0 z-50 flex items-center justify-center bg-ink-900/50 p-4"
      onClick={onClose}
    >
      <Card
        className="w-full max-w-lg bg-canvas"
        onClick={(e) => e.stopPropagation()}
      >
        <CardHeader className="flex flex-row items-center justify-between">
          <CardTitle>{title}</CardTitle>
          <button
            type="button"
            onClick={onClose}
            className="rounded p-1 text-ink-500 hover:bg-canvas-subtle"
          >
            <X className="h-4 w-4" />
          </button>
        </CardHeader>
        <CardContent>{children}</CardContent>
      </Card>
    </div>
  );
}

function AdjustmentModal({
  sale,
  onClose,
  onApply,
  busy,
}: {
  sale: { id: string; total: string; balance: string; currency: string };
  onClose: () => void;
  onApply: (payload: {
    sale_id: string;
    kind: "DISCOUNT" | "COMP" | "GRATUITY" | "TIP";
    amount: number;
    reason?: string;
    requested_by_user_id: string;
  }) => void;
  busy: boolean;
}) {
  const [kind, setKind] = React.useState<"DISCOUNT" | "COMP" | "GRATUITY" | "TIP">("DISCOUNT");
  const [amount, setAmount] = React.useState("");
  const [reason, setReason] = React.useState("");

  const amountNum = parseFloat(amount);
  const total = parseFloat(sale.total);

  const KINDS: Array<{ value: typeof kind; label: string; hint: string }> = [
    { value: "DISCOUNT", label: "Remise", hint: "Réduction partielle sur le montant." },
    { value: "COMP", label: "Offert", hint: "Article ou note entièrement offerte. Un motif est obligatoire." },
    { value: "GRATUITY", label: "Service", hint: "Frais de service ajoutés à la note." },
    { value: "TIP", label: "Pourboire", hint: "Pourboire discrétionnaire du client." },
  ];

  return (
    <UIModal title="Remise ou gratuité" onClose={onClose}>
      <div className="space-y-4">
        <Tooltip description="Choisissez le type d'ajustement : remise, offert, service ou pourboire.">
          <Field label="Type">
            <div className="grid grid-cols-2 gap-2">
              {KINDS.map((k) => (
                <button
                  key={k.value}
                  type="button"
                  onClick={() => setKind(k.value)}
                  className={`rounded-md border px-3 py-2 text-left text-xs font-medium transition-all ${
                    kind === k.value
                      ? "border-gold-500 bg-gold-50 text-ink-900"
                      : "border-ink-200 text-ink-700"
                  }`}
                >
                  <span className="block text-sm">{k.label}</span>
                  <span className="block text-[10px] font-normal text-ink-500">{k.hint}</span>
                </button>
              ))}
            </div>
          </Field>
        </Tooltip>

        <Tooltip description={`Montant en ${sale.currency}. Au-delà du seuil de l'établissement (10 % du total ou 25 000 XAF), un manager doit valider.`}>
          <Field
            label={`Montant (${sale.currency})`}
            hint={kind === "DISCOUNT" ? `Maximum : ${sale.total} ${sale.currency}` : undefined}
          >
            <Input
              type="number"
              inputMode="decimal"
              step={kind === "GRATUITY" || kind === "TIP" ? undefined : 25}
              value={amount}
              onChange={(e) => setAmount(e.target.value)}
              placeholder="0"
            />
          </Field>
        </Tooltip>

        <Tooltip description="Le motif est conservé dans la piste d'audit. Renseignez-le systématiquement, surtout pour un offert (COMP).">
          <Field label="Motif">
            <Input
              value={reason}
              onChange={(e) => setReason(e.target.value)}
              placeholder={kind === "COMP" ? "Obligatoire pour un offert" : "Optionnel"}
              required={kind === "COMP"}
            />
          </Field>
        </Tooltip>

        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Tooltip description="Envoie l'ajustement au serveur. Le total de la vente est recalculé.">
            <Button
              disabled={
                busy ||
                !amount ||
                isNaN(amountNum) ||
                amountNum <= 0 ||
                (kind === "DISCOUNT" && amountNum > total) ||
                (kind === "COMP" && !reason.trim())
              }
              onClick={() =>
                onApply({
                  sale_id: sale.id,
                  kind,
                  amount: amountNum,
                  reason: reason.trim() || undefined,
                  requested_by_user_id: sale.id, // backend resolves the actor
                })
              }
            >
              <Percent className="mr-1.5 h-4 w-4" />
              Appliquer
            </Button>
          </Tooltip>
        </div>
      </div>
    </UIModal>
  );
}
