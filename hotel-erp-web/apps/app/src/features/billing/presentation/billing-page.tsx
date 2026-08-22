"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { Plus, Search, FileText, AlertCircle, Banknote, Euro } from "lucide-react";
import {
  PageHeader,
  Button,
  Card,
  PageSpinner,
  EmptyState,
  PageError,
  ConfirmDialog,
  Input,
  Tabs,
  TabsList,
  TabsTrigger,
  TabsContent,
  Badge,
  DataTable,
  useToast,
} from "@/presentation/primitives";
import {
  useInvoiceList,
  useReceivableList,
  useCityLedgerList,
  useSendReminder,
  useWriteOff,
} from "./use-billing";
import { FindStayInvoiceDialog } from "./find-stay-invoice-dialog";
import { formatCurrency } from "@/presentation/formatters";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { useEstablishmentId } from "@hotel-erp/state";
import { INVOICE_STATUS_LABEL, INVOICE_STATUS_VARIANT } from "@/presentation/status/status-registry";
import type { Invoice, Receivable, CityLedgerAccount } from "@hotel-erp/domain-types";

export function BillingPage() {
  const establishmentId = useEstablishmentId();
  // Chantier 21 (M30-É11) — la facture de séjour est émise
  // automatiquement au check-out (`ConsolidateFolioIntoInvoiceAction`).
  // Ce dialogue la retrouve par référence de réservation ; voir son
  // en-tête pour pourquoi ce n'est pas une création manuelle.
  const [showFindInvoice, setShowFindInvoice] = React.useState(false);

  if (!establishmentId) {
    return (
      <EmptyState
        title="Aucun établissement actif"
        description="Sélectionnez un établissement dans le menu latéral pour accéder à sa facturation."
      />
    );
  }

  return (
    <div className="space-y-8">
      <PageHeader
        title="Facturation"
        description="Factures, paiements, créances et comptes city-ledger. Le cycle financier complet."
        actions={
          <Button
            variant="gold"
            leftIcon={<Search className="h-4 w-4" />}
            onClick={() => setShowFindInvoice(true)}
          >
            Facture d'un séjour
          </Button>
        }
      />

      {showFindInvoice && <FindStayInvoiceDialog onClose={() => setShowFindInvoice(false)} />}

      <Tabs defaultValue="invoices">
        <TabsList>
          <TabsTrigger value="invoices">Factures</TabsTrigger>
          <TabsTrigger value="receivables">Créances</TabsTrigger>
          <TabsTrigger value="city-ledger">City ledger</TabsTrigger>
        </TabsList>

        <TabsContent value="invoices"><InvoicesTab /></TabsContent>
        <TabsContent value="receivables"><ReceivablesTab /></TabsContent>
        <TabsContent value="city-ledger"><CityLedgerTab /></TabsContent>
      </Tabs>
    </div>
  );
}

function InvoicesTab() {
  const establishmentId = useEstablishmentId();
  const router = useRouter();
  const { data, isLoading, error, refetch } = useInvoiceList({ establishment_id: establishmentId ?? undefined });
  // F6-T3 — currency conversion: a USD invoice in an EUR-based
  // establishment shows "X USD ≈ Y EUR" below the base amount.
  const fx = useCurrencyConversion();

  if (isLoading) return <PageSpinner label="Chargement des factures…" />;

  // Chantier 24 — M30-É12 : état Erreur dédié, distinct de l'état Vide.
  if (error) {
    return (
      <PageError kind="load" title="Nous n'avons pas pu charger les factures" onRetry={() => refetch()} />
    );
  }

  const items = data?.data ?? [];

  return (
    <Card>
      {items.length === 0 ? (
        <EmptyState
          icon={<FileText className="h-6 w-6" />}
          title="Aucune facture"
          description="Les factures sont générées lors du check-out ou créées manuellement."
        />
      ) : (
        <DataTable<Invoice>
          rowKey={(i) => i.id}
          rows={items}
          onRowClick={(i) => router.push(`/billing/${i.id}`)}
          columns={[
            {
              key: "number",
              header: "N° Facture",
              width: "140px",
              cell: (i) => <span className="font-mono text-xs tracking-wider text-ink-900">{i.number}</span>,
            },
            {
              key: "customer",
              header: "Client",
              cell: (i) => (
                <div>
                  <p className="text-sm font-medium text-ink-900">{i.customer_name}</p>
                  <p className="text-xs text-ink-500">
                    {i.customer_kind === "GUEST" ? "Client" : "Entreprise"} · {i.scope}
                  </p>
                </div>
              ),
            },
            {
              key: "total",
              header: "Total",
              align: "right",
              cell: (i) => (
                <div className="font-mono text-sm tabular-nums text-ink-900">
                  <div>{formatCurrency(i.total, i.currency)}</div>
                  {i.currency !== fx.base && (
                    <div className="text-xs text-ink-500">
                      ≈ {fx.formatBase(Number(i.total))}
                    </div>
                  )}
                </div>
              ),
            },
            {
              key: "balance",
              header: "Solde",
              align: "right",
              cell: (i) => {
                const isPaid = i.balance === "0.00" || i.balance === "0";
                return (
                  <div
                    className={
                      isPaid
                        ? "font-mono text-sm tabular-nums text-emerald-700"
                        : "font-mono text-sm tabular-nums text-ruby-700"
                    }
                  >
                    <div>{formatCurrency(i.balance, i.currency)}</div>
                    {!isPaid && i.currency !== fx.base && (
                      <div className="text-xs text-ink-500">
                        ≈ {fx.formatBase(Number(i.balance))}
                      </div>
                    )}
                  </div>
                );
              },
            },
            {
              key: "issued",
              header: "Émise",
              cell: (i) => (
                <span className="font-mono text-xs text-ink-500">
                  {i.issued_at ? new Date(i.issued_at).toLocaleDateString("fr-FR") : "—"}
                </span>
              ),
            },
            {
              key: "status",
              header: "Statut",
              cell: (i) => <Badge variant={INVOICE_STATUS_VARIANT[i.status]}>{INVOICE_STATUS_LABEL[i.status]}</Badge>,
            },
          ]}
        />
      )}
    </Card>
  );
}

function ReceivablesTab() {
  const establishmentId = useEstablishmentId();
  const { data, isLoading, error, refetch } = useReceivableList({ establishment_id: establishmentId ?? undefined });
  const remind = useSendReminder();
  const writeOff = useWriteOff();
  const toast = useToast();
  const [writeOffFor, setWriteOffFor] = React.useState<Receivable | null>(null);
  const [writeOffReason, setWriteOffReason] = React.useState("");

  React.useEffect(() => {
    if (remind.isSuccess) toast.success("Relance envoyée.");
    if (writeOff.isSuccess) {
      toast.success("Créance passée en perte.");
      setWriteOffFor(null);
      setWriteOffReason("");
    }
    if (remind.isError && remind.error) toast.error(friendlyApiMessage(remind.error, "le rappel de facture"));
    if (writeOff.isError && writeOff.error) toast.error(friendlyApiMessage(writeOff.error, "la passation en perte"));
  }, [remind.isSuccess, remind.isError, remind.error, writeOff.isSuccess, writeOff.isError, writeOff.error, toast]);

  if (isLoading) return <PageSpinner label="Chargement des créances…" />;

  // Chantier 24 — M30-É12 : état Erreur dédié.
  if (error) {
    return (
      <PageError kind="load" title="Nous n'avons pas pu charger les créances" onRetry={() => refetch()} />
    );
  }

  const items = data?.data ?? [];

  return (
    <Card>
      <ConfirmDialog
        open={writeOffFor !== null}
        title={writeOffFor ? `Passer la créance de ${writeOffFor.customer_name} en perte ?` : ""}
        description={
          <div className="space-y-2">
            <p>Cette créance ne sera plus relancée. Le motif reste consultable dans l'historique.</p>
            <Input
              placeholder="Motif (obligatoire)"
              value={writeOffReason}
              onChange={(e) => setWriteOffReason(e.target.value)}
            />
          </div>
        }
        confirmLabel="Passer en perte"
        variant="destructive"
        loading={writeOff.isPending}
        onConfirm={() => {
          if (!writeOffFor || !writeOffReason.trim()) return;
          writeOff.mutate({ id: writeOffFor.id, reason: writeOffReason });
        }}
        onClose={() => {
          setWriteOffFor(null);
          setWriteOffReason("");
        }}
      />
      {items.length === 0 ? (
        <EmptyState
          icon={<AlertCircle className="h-6 w-6" />}
          title="Aucune créance"
          description="Aucune facture impayée au-delà de l'échéance."
        />
      ) : (
        <DataTable<Receivable>
          rowKey={(r) => r.id}
          rows={items}
          columns={[
            {
              key: "customer",
              header: "Client",
              cell: (r) => <span className="text-sm text-ink-900">{r.customer_name}</span>,
            },
            {
              key: "amount",
              header: "Montant",
              align: "right",
              cell: (r) => (
                <span className="font-mono text-sm tabular-nums text-ruby-700">
                  {r.amount} {r.currency}
                </span>
              ),
            },
            {
              key: "overdue",
              header: "Jours de retard",
              align: "right",
              cell: (r) => (
                <span className={cn(r.days_overdue > 30 ? "font-mono text-sm tabular-nums text-ruby-700" : "font-mono text-sm tabular-nums text-ink-700")}>
                  {r.days_overdue} j
                </span>
              ),
            },
            {
              key: "reminders",
              header: "Relances",
              align: "right",
              cell: (r) => (
                <span className="font-mono text-xs tabular-nums text-ink-700">
                  {r.reminder_count}
                </span>
              ),
            },
            {
              key: "status",
              header: "Statut",
              cell: (r) => (
                <Badge variant={
                  r.status === "written_off" ? "muted" :
                  r.status === "settled" ? "success" :
                  r.status === "escalated" ? "danger" : "warning"
                }>
                  {r.status === "in_collection" ? "En relance" :
                   r.status === "escalated" ? "Escaladée" :
                   r.status === "written_off" ? "Perte" : "Réglée"}
                </Badge>
              ),
            },
            {
              key: "actions", header: "", align: "right",
              cell: (r) => r.status === "in_collection" || r.status === "escalated" ? (
                <div className="flex justify-end gap-2">
                  <button
                    type="button"
                    onClick={(e) => { e.stopPropagation(); remind.mutate(r.id); }}
                    className="text-xs font-medium text-gold-700 hover:text-gold-800"
                  >
                    Relancer
                  </button>
                  <button
                    type="button"
                    onClick={(e) => {
                      e.stopPropagation();
                      setWriteOffFor(r);
                    }}
                    className="text-xs font-medium text-ruby-700 hover:text-ruby-800"
                  >
                    Perte
                  </button>
                </div>
              ) : null,
            },
          ]}
        />
      )}
    </Card>
  );
}

function CityLedgerTab() {
  const establishmentId = useEstablishmentId();
  const { data, isLoading, error, refetch } = useCityLedgerList({ establishment_id: establishmentId ?? undefined });

  if (isLoading) return <PageSpinner label="Chargement des comptes city-ledger…" />;

  // Chantier 24 — M30-É12 : état Erreur dédié.
  if (error) {
    return (
      <PageError kind="load" title="Nous n'avons pas pu charger les comptes city-ledger" onRetry={() => refetch()} />
    );
  }

  const items = data?.data ?? [];

  return (
    <Card>
      {items.length === 0 ? (
        <EmptyState
          icon={<Banknote className="h-6 w-6" />}
          title="Aucun compte city-ledger"
          description="Créez un compte pour vos partenaires entreprises avec paiement différé."
          action={<Button leftIcon={<Plus className="h-4 w-4" />}>Nouveau compte</Button>}
        />
      ) : (
        <DataTable<CityLedgerAccount>
          rowKey={(a) => a.id}
          rows={items}
          columns={[
            {
              key: "partner",
              header: "Partenaire",
              cell: (a) => <span className="text-sm font-medium text-ink-900">{a.partner_name}</span>,
            },
            {
              key: "credit_limit",
              header: "Limite",
              align: "right",
              cell: (a) => <span className="font-mono text-sm tabular-nums text-ink-700">{a.credit_limit}</span>,
            },
            {
              key: "balance",
              header: "Encours",
              align: "right",
              cell: (a) => {
                const limit = parseFloat(a.credit_limit);
                const bal = parseFloat(a.balance);
                const ratio = limit > 0 ? bal / limit : 0;
                return (
                  <span
                    className={
                      ratio > 0.9
                        ? "font-mono text-sm tabular-nums text-ruby-700"
                        : ratio > 0.5
                        ? "font-mono text-sm tabular-nums text-amber-700"
                        : "font-mono text-sm tabular-nums text-ink-700"
                    }
                  >
                    {a.balance}
                  </span>
                );
              },
            },
            {
              key: "terms",
              header: "Délai",
              align: "right",
              cell: (a) => <span className="font-mono text-xs text-ink-700">{a.payment_terms_days} j</span>,
            },
            {
              key: "status",
              header: "Statut",
              cell: (a) => <Badge variant={a.is_active ? "success" : "muted"}>{a.is_active ? "Actif" : "Inactif"}</Badge>,
            },
          ]}
        />
      )}
    </Card>
  );
}

// Helper import to avoid circular dep in destructuring.
import { cn } from "@hotel-erp/utils";
