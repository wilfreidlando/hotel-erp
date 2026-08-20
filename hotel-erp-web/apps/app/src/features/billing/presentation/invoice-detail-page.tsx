"use client";

/**
 * InvoiceDetailPage — Chantier 21 (ferme M30-É11).
 *
 * Écran de détail de facture — inexistant avant ce chantier (route
 * `/billing/[id]` absente, aucune ligne de la liste ne s'ouvrait, le
 * PDF généré côté serveur n'était atteignable depuis aucun écran).
 *
 * Le backend construit déjà correctement la facture consolidée de
 * séjour depuis le folio, automatiquement au check-out
 * (`ConsolidateFolioIntoInvoiceAction`, appelée par
 * `CheckInOutController::checkOut`) — ses lignes viennent bien du
 * folio (M30-7). Cet écran ne fait qu'afficher le résultat, émettre
 * (`POST .../issue`) et télécharger le PDF déjà généré côté serveur.
 * Aucun calcul (arrondi, taxe) n'est refait ici (M30-14/M30-15) — tous
 * les montants affichés viennent tels quels de la ressource serveur.
 */

import * as React from "react";
import Link from "next/link";
import { Download, FileText } from "lucide-react";
import {
  Card,
  CardHeader,
  CardBody,
  Badge,
  EmptyState,
  Button,
  ConfirmDialog,
  Skeleton,
  SkeletonText,
  Alert,
  useToast,
} from "@/presentation/primitives";
import { PageHeader } from "@/presentation/primitives/page-header";
import { useInvoice, useIssueInvoice } from "./use-billing";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { formatCurrency } from "@/presentation/formatters";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import {
  INVOICE_STATUS_LABEL,
  INVOICE_STATUS_VARIANT,
  FOLIO_CHARGE_SOURCE_LABEL,
} from "@/presentation/status/status-registry";
import type { Invoice } from "@hotel-erp/domain-types";

interface Props {
  invoiceId: string;
}

export function InvoiceDetailPage({ invoiceId }: Props) {
  const { session } = useSessionContext();
  const toast = useToast();
  const invoiceQuery = useInvoice(invoiceId);
  const issueInvoice = useIssueInvoice();
  const [downloading, setDownloading] = React.useState(false);
  // M30-8 — une facture émise est immuable, la correction ne passe
  // que par un avoir : le geste est confirmé explicitement, jamais un
  // simple clic qui émettrait sans confirmation.
  const [confirmIssue, setConfirmIssue] = React.useState(false);

  if (invoiceQuery.isLoading) return <InvoiceDetailSkeleton />;

  const invoice = invoiceQuery.data;
  if (!invoice) {
    return (
      <EmptyState
        icon={<FileText className="h-6 w-6" />}
        title="Facture introuvable"
        description="Cette facture n'existe pas ou vous n'y avez pas accès."
      />
    );
  }

  async function issueConfirmed(): Promise<void> {
    if (!invoice) return;
    try {
      await issueInvoice.mutateAsync(invoice.id);
      setConfirmIssue(false);
    } catch {
      // useIssueInvoice() affiche déjà un toast d'erreur convivial —
      // la boîte de confirmation reste ouverte pour laisser l'agent
      // réessayer sans reprendre toute la saisie.
    }
  }

  async function downloadPdf(): Promise<void> {
    if (!invoice) return;
    setDownloading(true);
    try {
      const client = createApiClient({ session });
      const blob = await client.billing.downloadInvoicePdf(invoice.id);
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = `${invoice.number}.pdf`;
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
      toast.success(`Facture ${invoice.number} téléchargée.`);
    } catch (err) {
      toast.error(friendlyApiMessage(err, "le téléchargement de la facture"));
    } finally {
      setDownloading(false);
    }
  }

  return (
    <div className="space-y-6 p-6">
      <PageHeader
        kicker="Module 30"
        title={`Facture ${invoice.number}`}
        breadcrumbs={[{ label: "Facturation", href: "/billing" }, { label: invoice.number }]}
        actions={
          <div className="flex gap-2">
            {invoice.status === "draft" && (
              <Button
                variant="gold"
                onClick={() => setConfirmIssue(true)}
                disabled={issueInvoice.isPending}
              >
                {issueInvoice.isPending ? "Émission…" : "Émettre la facture"}
              </Button>
            )}
            <Button
              variant="outline"
              leftIcon={<Download className="h-4 w-4" />}
              onClick={downloadPdf}
              disabled={downloading}
            >
              {downloading ? "Préparation…" : "Télécharger le PDF"}
            </Button>
          </div>
        }
      />

      <ConfirmDialog
        open={confirmIssue}
        title={`Émettre la facture ${invoice.number} ?`}
        description="Une fois émise, cette facture est définitive — aucune modification directe n'est possible, une correction passera obligatoirement par un avoir. Le client peut la recevoir dès cet instant."
        confirmLabel="Émettre définitivement"
        loading={issueInvoice.isPending}
        onConfirm={issueConfirmed}
        onClose={() => setConfirmIssue(false)}
      />

      {invoice.status === "draft" && (
        <Alert
          tone="info"
          title="Facture non émise"
          description="Cette facture est en brouillon — elle n'a pas encore été remise au client. Émettez-la pour figer son contenu (une facture émise est immuable ; toute correction passe par un avoir)."
        />
      )}

      <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
        <Card>
          <CardBody>
            <p className="text-xs uppercase tracking-wider text-ink-500">Statut</p>
            <div className="mt-1">
              <Badge variant={INVOICE_STATUS_VARIANT[invoice.status]}>
                {INVOICE_STATUS_LABEL[invoice.status]}
              </Badge>
            </div>
          </CardBody>
        </Card>
        <Card>
          <CardBody>
            <p className="text-xs uppercase tracking-wider text-ink-500">Total</p>
            <p className="mt-1 font-mono text-lg tabular-nums text-ink-900">
              {formatCurrency(invoice.total, invoice.currency)}
            </p>
          </CardBody>
        </Card>
        <Card>
          <CardBody>
            <p className="text-xs uppercase tracking-wider text-ink-500">Réglé</p>
            <p className="mt-1 font-mono text-lg tabular-nums text-ink-900">
              {formatCurrency(invoice.paid_amount, invoice.currency)}
            </p>
          </CardBody>
        </Card>
        <Card>
          <CardBody>
            <p className="text-xs uppercase tracking-wider text-ink-500">Solde</p>
            <p
              className={
                Number(invoice.balance) === 0
                  ? "mt-1 font-mono text-lg tabular-nums text-emerald-700"
                  : "mt-1 font-mono text-lg tabular-nums text-ruby-700"
              }
            >
              {formatCurrency(invoice.balance, invoice.currency)}
            </p>
          </CardBody>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <h3 className="font-display text-base text-ink-900">Client</h3>
        </CardHeader>
        <CardBody>
          <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <dt className="text-xs uppercase tracking-wider text-ink-500">Nom</dt>
              <dd className="mt-0.5 text-sm text-ink-900">{invoice.customer_name}</dd>
            </div>
            <div>
              <dt className="text-xs uppercase tracking-wider text-ink-500">Type</dt>
              <dd className="mt-0.5 text-sm text-ink-900">
                {invoice.customer_kind === "GUEST" ? "Client" : "Entreprise"}
              </dd>
            </div>
          </dl>
        </CardBody>
      </Card>

      <InvoiceLinesCard invoice={invoice} />
      <InvoiceTaxesCard invoice={invoice} />

      {invoice.reservation_id && (
        <Link
          href={`/reservations/${invoice.reservation_id}`}
          className="inline-block text-sm font-medium text-gold-700 hover:text-gold-800"
        >
          Voir la réservation associée →
        </Link>
      )}
    </div>
  );
}

// ============================================================================
// Lines / taxes — same-file sub-components, same convention as
// `reservation-detail-page.tsx` (FolioRecap, ReservationPayments).
// ============================================================================

function InvoiceLinesCard({ invoice }: { invoice: Invoice }) {
  return (
    <Card>
      <CardHeader>
        <h3 className="font-display text-base text-ink-900">Lignes ({invoice.lines.length})</h3>
      </CardHeader>
      <CardBody>
        {invoice.lines.length === 0 ? (
          <EmptyState title="Aucune ligne" description="Cette facture ne porte aucune ligne." />
        ) : (
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-ink-200 text-left text-xs uppercase tracking-wider text-ink-500">
                <th className="py-2">Prestation</th>
                <th className="py-2">Description</th>
                <th className="py-2 text-right">Quantité</th>
                <th className="py-2 text-right">Prix unitaire</th>
                <th className="py-2 text-right">Montant</th>
              </tr>
            </thead>
            <tbody>
              {invoice.lines.map((l) => (
                <tr key={l.id} className="border-b border-ink-100">
                  <td className="py-2">
                    <Badge variant="info">{(l.source && FOLIO_CHARGE_SOURCE_LABEL[l.source]) ?? "Autres"}</Badge>
                  </td>
                  <td className="py-2 text-ink-700">{l.description}</td>
                  <td className="py-2 text-right font-mono tabular-nums text-ink-700">{l.quantity}</td>
                  <td className="py-2 text-right font-mono tabular-nums text-ink-700">
                    {formatCurrency(l.unit_price, invoice.currency)}
                  </td>
                  <td className="py-2 text-right font-mono tabular-nums text-ink-900">
                    {formatCurrency(l.amount, invoice.currency)}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </CardBody>
    </Card>
  );
}

function InvoiceTaxesCard({ invoice }: { invoice: Invoice }) {
  if (invoice.tax_lines.length === 0) return null;

  return (
    <Card>
      <CardHeader>
        <h3 className="font-display text-base text-ink-900">Taxes</h3>
      </CardHeader>
      <CardBody>
        <table className="w-full text-sm">
          <thead>
            <tr className="border-b border-ink-200 text-left text-xs uppercase tracking-wider text-ink-500">
              <th className="py-2">Taxe</th>
              <th className="py-2 text-right">Base</th>
              <th className="py-2 text-right">Taux</th>
              <th className="py-2 text-right">Montant</th>
            </tr>
          </thead>
          <tbody>
            {invoice.tax_lines.map((t) => (
              <tr key={t.id} className="border-b border-ink-100">
                <td className="py-2 text-ink-700">{t.tax_label}</td>
                <td className="py-2 text-right font-mono tabular-nums text-ink-700">
                  {formatCurrency(t.base, invoice.currency)}
                </td>
                <td className="py-2 text-right font-mono tabular-nums text-ink-700">
                  {(Number(t.rate) * 100).toLocaleString("fr-FR")} %
                </td>
                <td className="py-2 text-right font-mono tabular-nums text-ink-900">
                  {formatCurrency(t.amount, invoice.currency)}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </CardBody>
    </Card>
  );
}

function InvoiceDetailSkeleton() {
  return (
    <div className="space-y-6 p-6">
      <div className="space-y-2">
        <Skeleton variant="text" width="20%" />
        <Skeleton variant="text" width="40%" height="2rem" />
      </div>
      <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
        {Array.from({ length: 4 }, (_, i) => (
          <Skeleton key={i} variant="block" height="5rem" />
        ))}
      </div>
      <Card>
        <CardBody className="space-y-3">
          <SkeletonText lines={4} />
        </CardBody>
      </Card>
    </div>
  );
}
