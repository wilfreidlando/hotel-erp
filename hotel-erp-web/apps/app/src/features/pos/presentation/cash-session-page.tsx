"use client";

import * as React from "react";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, StatCard,
  Modal, Field, Input,
  Tooltip,
} from "@/presentation/primitives";
import {
  Banknote, Power, Lock, TrendingUp, CircleDollarSign,
  Plus, Minus, Calculator, ArrowUpRight, ArrowDownRight,
  RefreshCw, Banknote as CashIcon,
} from "lucide-react";
import { formatCurrency, formatDateTime, getCurrencyStep } from "@/presentation/formatters";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { useToast } from "@/presentation/primitives";
import type {
  CashSession as DomainCashSession,
  CashSessionDetail,
  UUID,
} from "@hotel-erp/domain-types";

// XAF default denominations (M31-4). Operators can adjust via the
// declaration form — these are presets to seed the quick-entry UI.
const XAF_DENOMINATIONS = [10_000, 5_000, 2_000, 1_000, 500] as const;

export function CashSessionPage() {
  const { session } = useSessionContext();
  const establishmentId = (session?.establishmentId ?? "") as UUID | "";
  const toast = useToast();
  const qc = useQueryClient();

  const current = useQuery<DomainCashSession | null>({
    queryKey: ["cash-session-current", establishmentId],
    queryFn: async () => {
      if (!session || !establishmentId) return null;
      const client = createApiClient({ session });
      const res = await client.pos.currentCashSession(establishmentId);
      return res.data;
    },
    enabled: !!session && !!establishmentId,
    refetchInterval: 30_000,
  });

  const openSession = useMutation({
    mutationFn: async (input: { opening_float: string; notes?: string }) => {
      const client = createApiClient({ session });
      await client.pos.openCashSession({
        establishment_id: establishmentId,
        opening_float: input.opening_float,
        notes: input.notes,
      });
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["cash-session-current"] });
      toast.success("Session ouverte.");
    },
    onError: (e: Error) => toast.error(friendlyApiMessage(e, "l'ouverture de la session")),
  });

  const closeSession = useMutation({
    mutationFn: async (input: { id: UUID; closing_actual: string; notes?: string }) => {
      const client = createApiClient({ session });
      await client.pos.closeCashSession(input.id, {
        closing_actual: input.closing_actual,
        notes: input.notes,
      });
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["cash-session-current"] });
      toast.success("Session clôturée.");
    },
    onError: (e: Error) => toast.error(friendlyApiMessage(e, "la clôture de la session")),
  });

  return (
    <main className="mx-auto max-w-6xl p-6 lg:p-8">
      <Breadcrumbs items={[{ label: "Caisse" }]} className="mb-3" />

      <PageHeader
        title="Caisse"
        description="Une seule session active à la fois. Les ventes directes au comptoir y sont enregistrées automatiquement."
        actions={
          !current.data && (
            <OpenSessionInline
              onOpen={(amount) => openSession.mutateAsync({ opening_float: amount })}
              isPending={openSession.isPending}
            />
          )
        }
      />

      {!current.data && !current.isLoading && (
        <Card>
          <CardContent>
            <div className="flex flex-col items-center gap-4 py-12 text-center">
              <div className="rounded-full bg-canvas-subtle p-4">
                <Lock className="h-8 w-8 text-ink-400" />
              </div>
              <div>
                <p className="font-medium text-ink-900">Aucune session active</p>
                <p className="mt-1 text-sm text-ink-500">
                  Démarrez une session pour pouvoir encaisser les paiements au comptoir.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      )}

      {current.data && (
        <CashSessionWorkspace
          session={current.data}
          onClose={(closingActual, notes) =>
            closeSession.mutateAsync({
              id: current.data!.id,
              closing_actual: closingActual,
              notes,
            })
          }
          isClosing={closeSession.isPending}
        />
      )}
    </main>
  );
}

// ---------------------------------------------------------------------------
// Cash session workspace (Lot 4 — M31-4 / M31-5 / M31-8)
//
// Three columns:
//   1. Stats — fond, théorique, écart, ajustement arrondi
//   2. Comptage par coupure (M31-4) — grid de billets, total cumulé
//   3. Mouvements hors encaissement (M31-5) — entrée/sortie, historique
//
// Below: close button → modal de clôture avec calcul de rendu
// monnaie arrondi (M31-8, D-032).
// ---------------------------------------------------------------------------

function CashSessionWorkspace({
  session,
  onClose,
  isClosing,
}: {
  session: DomainCashSession;
  onClose: (closingActual: string, notes: string) => Promise<unknown>;
  isClosing: boolean;
}) {
  const { session: authSession } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();

  const detail = useQuery<CashSessionDetail | null>({
    queryKey: ["cash-session-detail", session.id],
    queryFn: async () => {
      if (!authSession) return null;
      const client = createApiClient({ session: authSession });
      const res = await client.pos.getCashSessionDetail(session.id);
      return res.data;
    },
    enabled: !!authSession,
    refetchInterval: 15_000,
  });

  const declareCounts = useMutation({
    mutationFn: async (counts: Array<{ denomination_value: number; count: number; notes?: string | null }>) => {
      const client = createApiClient({ session: authSession });
      return client.pos.declareCashCounts(session.id, counts);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["cash-session-detail", session.id] });
      qc.invalidateQueries({ queryKey: ["cash-session-current"] });
      toast.success("Comptage enregistré.");
    },
    onError: (e: Error) => toast.error(friendlyApiMessage(e, "le comptage par coupure")),
  });

  const declareMovement = useMutation({
    mutationFn: async (input: {
      direction: "IN" | "OUT";
      kind: "TOPUP" | "WITHDRAWAL" | "SAFE_DROP" | "SAFE_PICKUP" | "ADJUSTMENT";
      currency: string;
      amount: number;
      reason?: string | null;
    }) => {
      const client = createApiClient({ session: authSession });
      return client.pos.declareCashMovement(session.id, input);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["cash-session-detail", session.id] });
      toast.success("Mouvement enregistré.");
    },
    onError: (e: Error) => toast.error(friendlyApiMessage(e, "le mouvement de caisse")),
  });

  const currency = detail.data?.currency ?? "XAF";
  const theoretical = (() => {
    const opening = parseFloat(session.opening_float);
    const movements = detail.data?.movements ?? [];
    const movementsNet = movements.reduce((sum, m) => sum + (m.direction === "IN" ? m.amount : -m.amount), 0);
    return opening + movementsNet;
  })();
  const counted = (detail.data?.denominations ?? []).reduce(
    (sum, d) => sum + d.subtotal,
    0,
  );
  const discrepancy = counted - theoretical;
  const isClosed = !!session.closed_at;

  return (
    <>
      <div className="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4">
        <Tooltip description="Montant d'espèces présent dans le tiroir-caisse au démarrage de la session. Sert de base au calcul de l'écart.">
          <StatCard
            label="Fond initial"
            value={formatCurrency(session.opening_float, currency)}
            icon={<Banknote className="h-5 w-5" />}
          />
        </Tooltip>
        <Tooltip description="Montant attendu en caisse : fond initial + ventes directes au comptoir + mouvements. La différence avec le comptage physique donne l'écart.">
          <StatCard
            label="Théorique"
            value={formatCurrency(theoretical.toFixed(2), currency)}
            hint={isClosed ? "Clôturée" : "En cours de service"}
            icon={<TrendingUp className="h-5 w-5" />}
            variant="gold"
          />
        </Tooltip>
        <Tooltip description="Somme de vos billets et pièces comptés par coupure. Le total se met à jour à chaque ajout ou retrait d'une coupure.">
          <StatCard
            label="Comptage physique"
            value={formatCurrency(counted.toFixed(2), currency)}
            hint={counted === 0 ? "Pas encore compté" : undefined}
            icon={<Calculator className="h-5 w-5" />}
          />
        </Tooltip>
        <Tooltip description={
          discrepancy === 0
            ? "Caisse conforme : le comptage correspond au montant attendu."
            : discrepancy < 0
              ? "Manque : il manque de l'argent dans le tiroir-caisse. Au-delà du seuil de l'établissement, une validation manager est requise pour clôturer."
              : "Excédent : il y a plus d'argent que prévu. Idem, validation manager au-delà du seuil."
        }>
          <StatCard
            label="Écart"
            value={formatCurrency(discrepancy.toFixed(2), currency)}
            hint={discrepancy === 0 ? "OK" : discrepancy > 0 ? "Excédent" : "Manque"}
            icon={<CircleDollarSign className="h-5 w-5" />}
            variant={discrepancy === 0 ? "success" : discrepancy < 0 ? "destructive" : "warning"}
          />
        </Tooltip>
      </div>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_400px]">
        {/* Comptage par coupure */}
        <Card>
          <CardHeader>
            <div className="flex items-center justify-between">
              <div>
                <div className="flex items-center gap-2">
                  <Calculator className="h-5 w-5 text-gold-600" />
                  <CardTitle>Comptage par coupure</CardTitle>
                </div>
                <CardDescription>
                  Comptez vos billets et pièces par coupure, saisissez le nombre.
                  Le total se cumule automatiquement.
                </CardDescription>
              </div>
              {!isClosed && (
                <Tooltip description="Recharge les coupures depuis le serveur (utile si un autre caissier a modifié le comptage).">
                  <Button
                    variant="outline"
                    size="sm"
                    onClick={() => qc.invalidateQueries({ queryKey: ["cash-session-detail", session.id] })}
                  >
                    <RefreshCw className="mr-1.5 h-4 w-4" />
                    Rafraîchir
                  </Button>
                </Tooltip>
              )}
            </div>
          </CardHeader>
          <CardContent>
            <DenominationGrid
              denominations={XAF_DENOMINATIONS}
              initial={(detail.data?.denominations ?? []).reduce<Record<string, number>>((acc, d) => {
                acc[String(d.denomination_value)] = d.count;
                return acc;
              }, {})}
              currency={currency}
              disabled={isClosed || declareCounts.isPending}
              onSubmit={(counts) => {
                const rows = counts
                  .filter((c) => c.count > 0)
                  .map((c) => ({ denomination_value: c.value, count: c.count }));
                if (rows.length === 0) {
                  toast.info("Aucun comptage à enregistrer.");
                  return;
                }
                declareCounts.mutate(rows);
              }}
            />
          </CardContent>
        </Card>

        {/* Mouvements */}
        <Card>
          <CardHeader>
            <div className="flex items-center justify-between">
              <div>
                <div className="flex items-center gap-2">
                  <ArrowUpRight className="h-5 w-5 text-gold-600" />
                  <CardTitle>Mouvements de caisse</CardTitle>
                </div>
                <CardDescription>
                  Entrées et sorties d'espèces hors encaissement : remise au coffre,
                  approvisionnement, ajustement.
                </CardDescription>
              </div>
              {!isClosed && (
                <Tooltip description="Une entrée ajoute des espèces au tiroir-caisse (approvisionnement, retrait du coffre). Une sortie en enlève (prélèvement, dépôt au coffre, ajustement).">
                  <DeclareMovementInline
                    currency={currency}
                    isPending={declareMovement.isPending}
                    onDeclare={(input) =>
                      declareMovement.mutate({ ...input, currency })
                    }
                  />
                </Tooltip>
              )}
            </div>
          </CardHeader>
          <CardContent>
            <MovementHistory
              movements={detail.data?.movements ?? []}
              currency={currency}
              isLoading={detail.isLoading}
            />
          </CardContent>
        </Card>
      </div>

      {!isClosed && (
        <div className="mt-6 flex justify-end">
          <CloseSessionModal
            session={session}
            currency={currency}
            theoretical={theoretical}
            counted={counted}
            authSession={authSession}
            isPending={isClosing}
            onClose={(closingActual, notes) => onClose(closingActual, notes)}
          />
        </div>
      )}

      {isClosed && (
        <Card className="mt-6">
          <CardHeader>
            <CardTitle>Session clôturée</CardTitle>
            <CardDescription>
              Clôturée le {formatDateTime(session.closed_at)}.
            </CardDescription>
          </CardHeader>
          <CardContent>
            <p className="text-sm text-ink-700">
              Écart final :{" "}
              <strong className={discrepancy === 0 ? "text-emerald-600" : discrepancy < 0 ? "text-ruby-600" : "text-amber-600"}>
                {formatCurrency(discrepancy.toFixed(2), currency)}
              </strong>
              {discrepancy === 0 && " — tout est en ordre."}
              {discrepancy < 0 && " — un manque a été constaté. Déclarez un mouvement ADJUSTMENT si nécessaire."}
              {discrepancy > 0 && " — un excédent a été constaté."}
            </p>
          </CardContent>
        </Card>
      )}
    </>
  );
}

function DenominationGrid({
  denominations,
  initial,
  currency,
  disabled,
  onSubmit,
}: {
  denominations: ReadonlyArray<number>;
  initial: Record<string, number>;
  currency: string;
  disabled: boolean;
  onSubmit: (rows: Array<{ value: number; count: number }>) => void;
}) {
  const [counts, setCounts] = React.useState<Record<string, number>>(() => {
    const init: Record<string, number> = {};
    for (const v of denominations) init[String(v)] = initial[String(v)] ?? 0;
    return init;
  });
  const [custom, setCustom] = React.useState<{ value: string; count: string }>({ value: "", count: "" });

  React.useEffect(() => {
    setCounts((curr) => {
      const next: Record<string, number> = { ...curr };
      for (const v of denominations) {
        const stored = initial[String(v)];
        if (stored !== undefined) {
          next[String(v)] = stored;
        }
      }
      return next;
    });
  }, [initial]);

  const total = Object.entries(counts).reduce((sum, [k, c]) => {
    const v = parseInt(k, 10);
    return sum + v * c;
  }, 0);

  const inc = (v: number) => setCounts({ ...counts, [String(v)]: (counts[String(v)] ?? 0) + 1 });
  const dec = (v: number) =>
    setCounts({ ...counts, [String(v)]: Math.max(0, (counts[String(v)] ?? 0) - 1) });

  const addCustom = () => {
    const v = parseInt(custom.value, 10);
    const c = parseInt(custom.count, 10);
    if (isNaN(v) || isNaN(c) || v <= 0 || c <= 0) return;
    setCounts({ ...counts, [String(v)]: (counts[String(v)] ?? 0) + c });
    setCustom({ value: "", count: "" });
  };

  return (
    <div className="space-y-4">
      <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
        {denominations.map((v) => {
          const count = counts[String(v)] ?? 0;
          const subtotal = count * v;
          return (
            <div
              key={v}
              className={`rounded-md border ${count > 0 ? "border-gold-500 bg-gold-50/30" : "border-ink-200 bg-canvas"} p-3`}
            >
              <div className="flex items-center justify-between">
                <div>
                  <p className="font-display text-base text-ink-900">
                    {formatCurrency(v.toString(), currency)}
                  </p>
                  <p className="text-[10px] text-ink-500">×{count} = {formatCurrency(subtotal.toString(), currency)}</p>
                </div>
                <div className="flex items-center gap-1">
                  <Tooltip description={`Retirer un billet ou une pièce de ${formatCurrency(v.toString(), currency)} du comptage.`}>
                    <button
                      type="button"
                      onClick={() => dec(v)}
                      disabled={disabled || count === 0}
                      className="rounded-md border border-ink-200 p-1.5 hover:bg-canvas disabled:opacity-30"
                      aria-label={`Retirer un billet de ${v}`}
                    >
                      <Minus className="h-3 w-3" />
                    </button>
                  </Tooltip>
                  <Tooltip description={`Ajouter un billet ou une pièce de ${formatCurrency(v.toString(), currency)} au comptage.`}>
                    <button
                      type="button"
                      onClick={() => inc(v)}
                      disabled={disabled}
                      className="rounded-md border border-ink-200 p-1.5 hover:bg-canvas disabled:opacity-30"
                      aria-label={`Ajouter un billet de ${v}`}
                    >
                      <Plus className="h-3 w-3" />
                    </button>
                  </Tooltip>
                </div>
              </div>
            </div>
          );
        })}
      </div>

      <details className="rounded-md border border-ink-200 bg-canvas p-3">
        <summary className="cursor-pointer text-xs font-medium text-ink-700">
          Ajouter une autre coupure
        </summary>
        <div className="mt-2 flex items-end gap-2">
          <Field label="Valeur" className="flex-1">
            <Input
              type="number"
              inputMode="numeric"
              step={getCurrencyStep(currency)}
              value={custom.value}
              onChange={(e) => setCustom({ ...custom, value: e.target.value })}
              placeholder="Ex. 100"
            />
          </Field>
          <Field label="Nombre" className="flex-1">
            <Input
              type="number"
              inputMode="numeric"
              value={custom.count}
              onChange={(e) => setCustom({ ...custom, count: e.target.value })}
              placeholder="Ex. 3"
            />
          </Field>
          <Button variant="outline" onClick={addCustom} disabled={disabled}>
            <Plus className="h-4 w-4" />
            Ajouter
          </Button>
        </div>
      </details>

      <div className="flex items-center justify-between border-t border-ink-100 pt-4">
        <div>
          <p className="text-xs uppercase tracking-wider text-ink-500">Total compté</p>
          <p className="font-mono text-2xl tabular-nums text-gold-700">
            {formatCurrency(total.toString(), currency)}
          </p>
        </div>
        <Tooltip description="Envoie le comptage au serveur. Vous pouvez le corriger autant de fois que nécessaire avant la clôture.">
          <Button
            variant="primary"
            onClick={() =>
              onSubmit(
                Object.entries(counts).map(([value, count]) => ({
                  value: parseInt(value, 10),
                  count,
                })),
              )
            }
            disabled={disabled}
          >
            <Calculator className="mr-1.5 h-4 w-4" />
            Enregistrer le comptage
          </Button>
        </Tooltip>
      </div>
    </div>
  );
}

function DeclareMovementInline({
  currency,
  isPending,
  onDeclare,
}: {
  currency: string;
  isPending: boolean;
  onDeclare: (input: {
    direction: "IN" | "OUT";
    kind: "TOPUP" | "WITHDRAWAL" | "SAFE_DROP" | "SAFE_PICKUP" | "ADJUSTMENT";
    amount: number;
    reason?: string | null;
  }) => void;
}) {
  const [open, setOpen] = React.useState(false);
  const [direction, setDirection] = React.useState<"IN" | "OUT">("IN");
  const [kind, setKind] = React.useState<"TOPUP" | "WITHDRAWAL" | "SAFE_DROP" | "SAFE_PICKUP" | "ADJUSTMENT">("TOPUP");
  const [amount, setAmount] = React.useState("");
  const [reason, setReason] = React.useState("");

  return (
    <>
      <Button size="sm" onClick={() => setOpen(true)} disabled={isPending}>
        <Plus className="mr-1.5 h-4 w-4" />
        Nouveau mouvement
      </Button>
      <Modal title="Nouveau mouvement de caisse" onClose={() => setOpen(false)}>
        <div className="space-y-4">
          <div className="grid grid-cols-2 gap-2">
            <button
              type="button"
              onClick={() => setDirection("IN")}
              className={`rounded-md border px-3 py-2 text-sm font-medium ${
                direction === "IN"
                  ? "border-emerald-500 bg-emerald-50 text-emerald-900"
                  : "border-ink-200 text-ink-700"
              }`}
            >
              <ArrowUpRight className="mr-1 inline h-3 w-3" />
              Entrée
            </button>
            <button
              type="button"
              onClick={() => setDirection("OUT")}
              className={`rounded-md border px-3 py-2 text-sm font-medium ${
                direction === "OUT"
                  ? "border-ruby-500 bg-ruby-50 text-ruby-900"
                  : "border-ink-200 text-ink-700"
              }`}
            >
              <ArrowDownRight className="mr-1 inline h-3 w-3" />
              Sortie
            </button>
          </div>

          <Tooltip description="Choisissez la nature du mouvement selon le sens : entrée (argent qui arrive dans la caisse) ou sortie (argent qui quitte la caisse).">
            <Field label="Nature">
              <select
                value={kind}
                onChange={(e) => setKind(e.target.value as typeof kind)}
                className="h-10 w-full rounded-control border border-ink-200 bg-canvas px-3 text-sm text-ink-900"
              >
                {direction === "IN" ? (
                  <>
                    <option value="TOPUP">Approvisionnement (banque → caisse)</option>
                    <option value="SAFE_PICKUP">Retrait du coffre</option>
                    <option value="ADJUSTMENT">Ajustement (correction)</option>
                  </>
                ) : (
                  <>
                    <option value="WITHDRAWAL">Prélèvement (caisse → banque)</option>
                    <option value="SAFE_DROP">Remise au coffre</option>
                    <option value="ADJUSTMENT">Ajustement (correction)</option>
                  </>
                )}
              </select>
            </Field>
          </Tooltip>

          <Tooltip description={`Le montant est saisi dans la devise de l'établissement (${currency}). Il sera arrondi au multiple de 25.`}>
            <Field label="Montant" hint={`Saisi en ${currency}, arrondi au multiple de 25.`}>
              <Input
                type="number"
                inputMode="decimal"
                step={getCurrencyStep(currency)}
                value={amount}
                onChange={(e) => setAmount(e.target.value)}
                placeholder="0"
              />
            </Field>
          </Tooltip>

          <Tooltip description="Le motif est conservé dans la piste d'audit. Renseignez-le systématiquement, surtout pour les ajustements.">
            <Field label="Motif">
              <Input
                value={reason}
                onChange={(e) => setReason(e.target.value)}
                placeholder="Ex. Approvisionnement du matin"
              />
            </Field>
          </Tooltip>

          <div className="flex justify-end gap-2 pt-2">
            <Button variant="outline" onClick={() => setOpen(false)}>
              Annuler
            </Button>
            <Button
              disabled={isPending || !amount || parseFloat(amount) <= 0}
              onClick={() => {
                onDeclare({
                  direction,
                  kind,
                  amount: parseFloat(amount),
                  reason: reason || null,
                });
                setOpen(false);
                setAmount("");
                setReason("");
              }}
            >
              Enregistrer
            </Button>
          </div>
        </div>
      </Modal>
    </>
  );
}

function MovementHistory({
  movements,
  currency,
  isLoading,
}: {
  movements: Array<{ id: UUID; direction: "IN" | "OUT"; kind: string; amount: number; reason: string | null; declared_at: string }>;
  currency: string;
  isLoading: boolean;
}) {
  if (isLoading) {
    return <p className="py-4 text-center text-xs italic text-ink-400">Chargement…</p>;
  }
  if (movements.length === 0) {
    return (
      <p className="py-6 text-center text-xs italic text-ink-400">
        Aucun mouvement enregistré.
      </p>
    );
  }
  const totalIn = movements.filter((m) => m.direction === "IN").reduce((s, m) => s + m.amount, 0);
  const totalOut = movements.filter((m) => m.direction === "OUT").reduce((s, m) => s + m.amount, 0);

  return (
    <div className="space-y-2">
      <div className="flex items-center justify-between rounded-md bg-canvas px-3 py-2 text-xs">
        <div className="flex items-center gap-1.5 text-emerald-700">
          <ArrowUpRight className="h-3 w-3" />
          Entrées&nbsp;<span className="font-mono tabular-nums">{formatCurrency(totalIn.toString(), currency)}</span>
        </div>
        <div className="flex items-center gap-1.5 text-ruby-700">
          <ArrowDownRight className="h-3 w-3" />
          Sorties&nbsp;<span className="font-mono tabular-nums">{formatCurrency(totalOut.toString(), currency)}</span>
        </div>
      </div>
      <div className="space-y-1">
        {movements.slice(0, 8).map((m) => (
          <div
            key={m.id}
            className={`flex items-center justify-between rounded-md border p-2 text-xs ${
              m.direction === "IN"
                ? "border-emerald-100 bg-emerald-50/30"
                : "border-ruby-100 bg-ruby-50/30"
            }`}
          >
            <div>
              <p className="font-medium text-ink-900">
                {m.direction === "IN" ? "↑" : "↓"} {m.kind}
              </p>
              <p className="text-[10px] text-ink-500">
                {new Date(m.declared_at).toLocaleString("fr-FR")} {m.reason && `· ${m.reason}`}
              </p>
            </div>
            <span className="font-mono tabular-nums text-ink-900">
              {formatCurrency(m.amount.toString(), currency)}
            </span>
          </div>
        ))}
        {movements.length > 8 && (
          <p className="text-[10px] italic text-ink-400">+{movements.length - 8} autre(s)…</p>
        )}
      </div>
    </div>
  );
}

function CloseSessionModal({
  session,
  currency,
  theoretical,
  counted,
  authSession,
  isPending,
  onClose,
}: {
  session: DomainCashSession;
  currency: string;
  theoretical: number;
  counted: number;
  authSession: ReturnType<typeof useSessionContext>["session"];
  isPending: boolean;
  onClose: (closingActual: string, notes: string) => Promise<unknown>;
}) {
  const [open, setOpen] = React.useState(false);
  const [closingActual, setClosingActual] = React.useState(counted.toFixed(2));
  const [tendered, setTendered] = React.useState("");
  const [notes, setNotes] = React.useState("");
  const toast = useToast();

  // Live round-change computation (M31-8, D-032)
  const roundChange = useQuery({
    queryKey: ["cash-session-round-change", session.id, counted, tendered, currency],
    queryFn: async () => {
      if (!authSession || !tendered || parseFloat(tendered) <= 0) return null;
      const client = createApiClient({ session: authSession });
      const res = await client.pos.computeRoundChange(session.id, {
        exact_total: counted,
        amount_tendered: parseFloat(tendered),
        currency,
      });
      return res.data;
    },
    enabled: !!authSession && !!tendered,
    staleTime: 0,
  });

  React.useEffect(() => {
    setClosingActual(counted.toFixed(2));
  }, [counted]);

  const discrepancy = parseFloat(closingActual || "0") - theoretical;

  return (
    <>
      <Tooltip description="Verrouille la session : aucune vente ne peut plus y être rattachée. Au-delà du seuil d'écart configuré, un manager devra valider.">
        <Button variant="primary" onClick={() => setOpen(true)}>
          <Lock className="mr-2 h-4 w-4" />
          Clôturer la session
        </Button>
      </Tooltip>
      <Modal title="Clôture de la session de caisse" onClose={() => setOpen(false)}>
        <div className="space-y-4">
          <div className="rounded-md bg-canvas p-3">
            <p className="text-xs uppercase tracking-wider text-ink-500">Théorique attendu</p>
            <p className="font-mono text-xl tabular-nums text-ink-900">
              {formatCurrency(theoretical.toFixed(2), currency)}
            </p>
          </div>

          <Field label="Montant effectivement compté en caisse">
            <Input
              type="number"
              inputMode="decimal"
              step={getCurrencyStep(currency)}
              value={closingActual}
              onChange={(e) => setClosingActual(e.target.value)}
            />
          </Field>

          <p
            className={`text-sm font-medium ${
              discrepancy === 0
                ? "text-emerald-600"
                : discrepancy < 0
                  ? "text-ruby-600"
                  : "text-amber-600"
            }`}
          >
            {discrepancy === 0 && "Caisse conforme."}
            {discrepancy !== 0 &&
              `Écart : ${formatCurrency(discrepancy.toFixed(2), currency)} ${discrepancy < 0 ? "(manque)" : "(excédent)"}`}
          </p>

          <Tooltip description="Outil d'aide : saisissez le montant que le client vous donne pour savoir combien lui rendre. La monnaie est arrondie au multiple de 25 XAF (règle de la devise).">
            <div className="rounded-md border border-ink-200 p-3">
              <p className="text-xs font-medium text-ink-700">Calcul de rendu monnaie</p>
              <p className="mt-1 text-[10px] text-ink-500">
                Saisissez le montant donné par le client pour calculer la monnaie à
                rendre (arrondie au multiple de 25 XAF).
              </p>
            <div className="mt-2 flex items-end gap-2">
              <Field label="Montant donné" className="flex-1">
                <Input
                  type="number"
                  inputMode="decimal"
                  step={getCurrencyStep(currency)}
                  value={tendered}
                  onChange={(e) => setTendered(e.target.value)}
                  placeholder="Ex. 5000"
                />
              </Field>
            </div>
            {roundChange.data && (
              <div className="mt-2 rounded-md bg-canvas p-2 text-sm">
                <div className="flex justify-between">
                  <span className="text-ink-700">À rendre</span>
                  <span className="font-mono tabular-nums text-gold-700">
                    {formatCurrency(roundChange.data.change.toString(), currency)}
                  </span>
                </div>
                {roundChange.data.adjustment_cents !== 0 && (
                  <div className="flex justify-between text-[10px] text-ink-500">
                    <span>Écart d'arrondi (cumul sur la session)</span>
                    <span className="font-mono tabular-nums">
                      {roundChange.data.adjustment_cents > 0 ? "+" : ""}
                      {roundChange.data.adjustment_cents} cents
                    </span>
                  </div>
                )}
              </div>
            )}
            </div>
          </Tooltip>

          <Field label="Notes de clôture">
            <Input
              value={notes}
              onChange={(e) => setNotes(e.target.value)}
              placeholder="Remarques, incident…"
            />
          </Field>

          <div className="flex justify-end gap-2 pt-2">
            <Button variant="outline" onClick={() => setOpen(false)}>
              Annuler
            </Button>
            <Button
              variant="primary"
              disabled={isPending || !closingActual}
              onClick={async () => {
                try {
                  await onClose(closingActual, notes);
                } catch (e) {
                  toast.error(friendlyApiMessage(e as Error, "la clôture"));
                }
              }}
            >
              <Lock className="mr-1.5 h-4 w-4" />
              Valider la clôture
            </Button>
          </div>
        </div>
      </Modal>
    </>
  );
}

function OpenSessionInline({
  onOpen,
  isPending,
}: {
  onOpen: (amount: string) => Promise<unknown>;
  isPending: boolean;
}) {
  const [amount, setAmount] = React.useState("10000");
  return (
    <div className="flex items-center gap-2">
      <span className="text-sm text-ink-500">Fond initial</span>
      <input
        type="number"
        value={amount}
        onChange={(e) => setAmount(e.target.value)}
        step="25"
        className="w-32 rounded-md border border-ink-200 px-3 py-2 text-sm"
      />
      <Button variant="primary" onClick={() => onOpen(amount)} disabled={isPending}>
        <Power className="mr-2 h-4 w-4" />
        Démarrer la session
      </Button>
    </div>
  );
}
