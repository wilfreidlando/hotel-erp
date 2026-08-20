"use client";

import * as React from "react";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, PageHeader, StatusBadge, StatCard,
} from "@/presentation/primitives";
import {
  Banknote, Power, Lock, Receipt, TrendingUp, CircleDollarSign,
} from "lucide-react";
import { formatCurrency, formatDateTime } from "@/presentation/formatters";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { useToast } from "@/presentation/primitives";
import type { CashSession as DomainCashSession, UUID } from "@hotel-erp/domain-types";

export function CashSessionPage() {
  const { session } = useSessionContext();
  const establishmentId = (session?.establishmentId ?? "") as UUID | "";
  const qc = useQueryClient();
  const toast = useToast();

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
      toast.success("Session de caisse ouverte.");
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
    <main className="mx-auto max-w-5xl p-6 lg:p-8">
      <Breadcrumbs items={[{ label: "Caisse" }]} className="mb-3" />

      <PageHeader
        title="Caisse"
        description="Session de caisse active. Chaque vente POS en paiement direct y est comptabilisée."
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
                <p className="font-medium text-ink-900">Aucune session ouverte</p>
                <p className="mt-1 text-sm text-ink-500">
                  Démarrez une session de caisse pour pouvoir encaisser les paiements directs.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      )}

      {current.data && (
        <>
          <div className="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
            <StatCard
              label="Fond de caisse"
              value={formatCurrency(current.data.opening_float)}
              icon={<Banknote className="h-5 w-5" />}
            />
            <StatCard
              label="Théorique"
              value={formatCurrency(current.data.closing_theoretical ?? "0")}
              hint={current.data.closed_at ? "Clôturée" : "En cours de service"}
              icon={<TrendingUp className="h-5 w-5" />}
              variant="gold"
            />
            <StatCard
              label="Écart"
              value={formatCurrency(current.data.discrepancy ?? "0")}
              icon={<CircleDollarSign className="h-5 w-5" />}
            />
          </div>

          <Card>
            <CardHeader>
              <CardTitle>Session active</CardTitle>
              <CardDescription>
                Ouverte le {formatDateTime(current.data.opened_at)}.
                {current.data.closed_at && ` Clôturée le ${formatDateTime(current.data.closed_at)}.`}
              </CardDescription>
            </CardHeader>
            <CardContent>
              {!current.data.closed_at && (
                <CloseSessionInline
                  sessionId={current.data.id}
                  onClose={(closingActual, notes) =>
                    closeSession.mutateAsync({ id: current.data!.id, closing_actual: closingActual, notes })
                  }
                  isPending={closeSession.isPending}
                />
              )}
              {current.data.closed_at && (
                <div className="text-sm text-ink-700">
                  <p>
                    Session clôturée. L'écart constaté est de{" "}
                    <strong className="text-ink-900">
                      {formatCurrency(current.data.discrepancy ?? "0")}
                    </strong>
                    .
                  </p>
                </div>
              )}
            </CardContent>
          </Card>
        </>
      )}
    </main>
  );
}

function OpenSessionInline({
  onOpen,
  isPending,
}: {
  onOpen: (amount: string) => Promise<unknown>;
  isPending: boolean;
}) {
  const [amount, setAmount] = React.useState("100.00");
  return (
    <div className="flex items-center gap-2">
      <span className="text-sm text-ink-500">Fond initial</span>
      <input
        type="number"
        value={amount}
        onChange={(e) => setAmount(e.target.value)}
        step="0.01"
        className="w-32 rounded-md border border-ink-200 px-3 py-2 text-sm"
      />
      <Button
        variant="primary"
        onClick={() => onOpen(amount)}
        disabled={isPending}
      >
        <Power className="mr-2 h-4 w-4" />
        Démarrer la session
      </Button>
    </div>
  );
}

function CloseSessionInline({
  sessionId,
  onClose,
  isPending,
}: {
  sessionId: UUID;
  onClose: (closingActual: string, notes: string) => Promise<unknown>;
  isPending: boolean;
}) {
  const [closingActual, setClosingActual] = React.useState("");
  const [notes, setNotes] = React.useState("");

  return (
    <div className="space-y-4">
      <div>
        <label className="mb-2 block text-sm font-medium text-ink-700">
          Montant compté en caisse
        </label>
        <input
          type="number"
          step="0.01"
          value={closingActual}
          onChange={(e) => setClosingActual(e.target.value)}
          placeholder="0.00"
          className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
        />
        <p className="mt-1 text-xs text-ink-500">
          Comptez tous les billets et pièces en caisse, puis saisissez le total.
        </p>
      </div>
      <div>
        <label className="mb-2 block text-sm font-medium text-ink-700">
          Notes de clôture (optionnel)
        </label>
        <textarea
          value={notes}
          onChange={(e) => setNotes(e.target.value)}
          rows={2}
          placeholder="Remarques, incident, …"
          className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
        />
      </div>
      <Button
        variant="primary"
        onClick={() => onClose(closingActual, notes)}
        disabled={!closingActual || isPending}
      >
        <Lock className="mr-2 h-4 w-4" />
        Clôturer la session
      </Button>
    </div>
  );
}
