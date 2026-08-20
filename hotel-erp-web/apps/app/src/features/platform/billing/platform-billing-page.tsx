"use client";

import * as React from "react";
import { Receipt, Download, FileMinus, Check } from "lucide-react";
import {
  PageHeader,
  Card,
  Badge,
  PageSpinner,
  EmptyState,
  DataTable,
  Modal,
  Field,
  Input,
  Select,
  Button,
  PageError,
} from "@/presentation/primitives";
import {
  useSubscriptionInvoices,
  useSubscriptionInvoice,
  useDownloadInvoicePdf,
  useChangeInvoiceStatus,
  useIssueInvoiceCreditNote,
} from "@/features/platform/use-platform";
import { formatCurrency, formatDate } from "@/presentation/formatters";
import type { SubscriptionInvoice, SubscriptionInvoiceStatus } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";

const STATUS_VARIANT: Record<SubscriptionInvoiceStatus, "success" | "warning" | "danger" | "muted"> = {
  pending: "warning",
  paid: "success",
  overdue: "danger",
  void: "muted",
};

const STATUS_LABEL: Record<SubscriptionInvoiceStatus, string> = {
  pending: "En attente",
  paid: "Payée",
  overdue: "En retard",
  void: "Annulée (avoir)",
};

const STATUS_FILTERS: (SubscriptionInvoiceStatus | "all")[] = ["all", "pending", "paid", "overdue", "void"];

/**
 * Facturation SaaS — cycle complet (D-046, chantier 15 lot 6).
 *
 * Génération automatique à la souscription et au renouvellement
 * (backend), consultation, téléchargement PDF, changement de statut,
 * correction par avoir depuis cet écran. Une facture émise n'est
 * jamais modifiée ni supprimée — la seule correction possible est
 * un avoir, qui la fait passer au statut « Annulée ».
 */
export function PlatformBillingPage() {
  const [statusFilter, setStatusFilter] = React.useState<SubscriptionInvoiceStatus | "all">("all");
  const { data, isLoading, error } = useSubscriptionInvoices(
    statusFilter === "all" ? undefined : { status: statusFilter },
  );
  const [selectedId, setSelectedId] = React.useState<string | null>(null);

  const items = data?.data ?? [];

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Clients"
        title="Facturation SaaS"
        description="Factures d'abonnement générées automatiquement à la souscription et à chaque renouvellement, tous groupes clients confondus."
      />

      <div className="flex flex-wrap gap-2">
        {STATUS_FILTERS.map((s) => (
          <button
            key={s}
            type="button"
            onClick={() => setStatusFilter(s)}
            className={`rounded-full border px-3 py-1 text-xs font-medium transition-colors ${
              statusFilter === s
                ? "border-gold-500 bg-gold-50 text-gold-700"
                : "border-ink-200 text-ink-500 hover:border-ink-300"
            }`}
          >
            {s === "all" ? "Toutes" : STATUS_LABEL[s]}
          </button>
        ))}
      </div>

      {isLoading && <PageSpinner label="Chargement des factures…" />}
      {error && <PageError kind="load" description={friendlyApiMessage(error.message)} />}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          icon={<Receipt className="h-6 w-6" />}
          title="Aucune facture pour le moment"
          description="Une facture apparaît ici dès qu'un groupe souscrit à un plan payant, ou au renouvellement d'une période."
        />
      )}
      {!isLoading && !error && items.length > 0 && (
        <Card>
          <DataTable<SubscriptionInvoice>
            rowKey={(inv) => inv.id}
            rows={items}
            columns={[
              {
                key: "number",
                header: "Facture",
                cell: (inv) => (
                  <button
                    type="button"
                    onClick={() => setSelectedId(inv.id)}
                    className="font-mono text-sm text-gold-700 hover:underline"
                  >
                    {inv.number}
                  </button>
                ),
              },
              {
                key: "group",
                header: "Groupe",
                cell: (inv) => (
                  <div>
                    <p className="text-sm text-ink-900">{inv.group_name ?? "—"}</p>
                    {inv.plan_name && <p className="mt-0.5 text-xs text-ink-500">{inv.plan_name}</p>}
                  </div>
                ),
              },
              {
                key: "period",
                header: "Période",
                cell: (inv) => (
                  <span className="text-xs text-ink-700">
                    {formatDate(inv.period_start)} – {formatDate(inv.period_end)}
                  </span>
                ),
              },
              {
                key: "total",
                header: "Total",
                width: "140px",
                align: "right",
                cell: (inv) => (
                  <span className="font-mono text-sm tabular-nums text-ink-900">
                    {formatCurrency(inv.total, inv.currency)}
                  </span>
                ),
              },
              {
                key: "status",
                header: "Statut",
                width: "140px",
                cell: (inv) => <Badge variant={STATUS_VARIANT[inv.status]}>{STATUS_LABEL[inv.status]}</Badge>,
              },
              {
                key: "actions",
                header: "",
                align: "right",
                cell: (inv) => (
                  <Button variant="ghost" size="sm" onClick={() => setSelectedId(inv.id)}>
                    Détail
                  </Button>
                ),
              },
            ]}
          />
        </Card>
      )}

      {selectedId && (
        <InvoiceDetailSheet id={selectedId} onClose={() => setSelectedId(null)} />
      )}
    </div>
  );
}

function InvoiceDetailSheet({ id, onClose }: { id: string; onClose: () => void }) {
  const { data: invoice, isLoading } = useSubscriptionInvoice(id);
  const download = useDownloadInvoicePdf();
  const changeStatus = useChangeInvoiceStatus();
  const issueCreditNote = useIssueInvoiceCreditNote();
  const [creditNoteOpen, setCreditNoteOpen] = React.useState(false);
  const [reason, setReason] = React.useState("");

  return (
    <Modal size="lg" open onClose={onClose} title={invoice ? `Facture ${invoice.number}` : "Facture"}>
      {isLoading || !invoice ? (
        <div className="px-6 pb-8 pt-6">
          <PageSpinner label="Chargement de la facture…" />
        </div>
      ) : (
        <div className="flex flex-col gap-5 px-6 pb-8 pt-6">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-sm text-ink-500">{invoice.group_name ?? "—"} — {invoice.plan_name ?? "—"}</p>
              <p className="mt-0.5 text-xs text-ink-400">
                Période du {formatDate(invoice.period_start)} au {formatDate(invoice.period_end)}
              </p>
            </div>
            <Badge variant={STATUS_VARIANT[invoice.status]}>{STATUS_LABEL[invoice.status]}</Badge>
          </div>

          <div className="rounded-md border border-ink-200">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-ink-100 text-xs uppercase tracking-wide text-ink-500">
                  <th className="px-3 py-2 text-left">Description</th>
                  <th className="px-3 py-2 text-right">Montant</th>
                </tr>
              </thead>
              <tbody>
                {(invoice.line_items ?? []).map((line, i) => (
                  <tr key={i} className="border-b border-ink-50 last:border-0">
                    <td className="px-3 py-2">{line.label}</td>
                    <td className="px-3 py-2 text-right font-mono tabular-nums">
                      {formatCurrency(line.amount, invoice.currency)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
            <div className="flex justify-end border-t border-ink-200 px-3 py-2">
              <span className="text-sm font-semibold text-ink-900">
                Total : {formatCurrency(invoice.total, invoice.currency)}
              </span>
            </div>
          </div>

          {invoice.credit_notes && invoice.credit_notes.length > 0 && (
            <div>
              <p className="mb-2 text-xs font-medium uppercase tracking-wider text-ink-500">Avoirs émis</p>
              <ul className="space-y-1">
                {invoice.credit_notes.map((cn) => (
                  <li key={cn.id} className="flex items-center justify-between text-sm">
                    <span>
                      {cn.number} — {cn.reason}
                    </span>
                    <span className="font-mono tabular-nums text-ink-700">
                      {formatCurrency(cn.amount, cn.currency)}
                    </span>
                  </li>
                ))}
              </ul>
            </div>
          )}

          <div className="flex flex-wrap items-center gap-2 border-t border-ink-100 pt-4">
            <Button
              variant="outline"
              size="sm"
              leftIcon={<Download className="h-3.5 w-3.5" />}
              isLoading={download.isPending}
              onClick={() => download.mutate(invoice.id)}
            >
              Télécharger le PDF
            </Button>

            {invoice.status !== "void" && (
              <>
                <Select
                  value={invoice.status}
                  onChange={(e) =>
                    changeStatus.mutate({ id: invoice.id, status: e.target.value as SubscriptionInvoiceStatus })
                  }
                  disabled={changeStatus.isPending}
                  className="h-9 w-auto"
                >
                  <option value="pending">En attente</option>
                  <option value="paid">Payée</option>
                  <option value="overdue">En retard</option>
                </Select>

                <Button
                  variant="outline"
                  size="sm"
                  leftIcon={<FileMinus className="h-3.5 w-3.5" />}
                  onClick={() => setCreditNoteOpen(true)}
                >
                  Émettre un avoir
                </Button>
              </>
            )}
          </div>

          {creditNoteOpen && (
            <form
              onSubmit={(e) => {
                e.preventDefault();
                if (!reason.trim()) return;
                issueCreditNote.mutate(
                  { id: invoice.id, reason: reason.trim() },
                  { onSuccess: () => setCreditNoteOpen(false) },
                );
              }}
              className="flex flex-col gap-3 rounded-md border border-ink-200 bg-canvas-subtle p-4"
            >
              <p className="text-xs text-ink-500">
                Un avoir corrige cette facture — elle passera au statut « Annulée » et ne pourra plus être modifiée.
              </p>
              <Field label="Motif" required>
                <Input value={reason} onChange={(e) => setReason(e.target.value)} placeholder="Erreur de plan facturé…" />
              </Field>
              <div className="flex justify-end gap-2">
                <Button type="button" variant="outline" size="sm" onClick={() => setCreditNoteOpen(false)}>
                  Annuler
                </Button>
                <Button
                  type="submit"
                  variant="primary"
                  size="sm"
                  isLoading={issueCreditNote.isPending}
                  leftIcon={<Check className="h-3.5 w-3.5" />}
                >
                  Confirmer l'avoir
                </Button>
              </div>
            </form>
          )}
        </div>
      )}
    </Modal>
  );
}
