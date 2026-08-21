"use client";

import { useParams } from "next/navigation";
import Link from "next/link";
import {
  ArrowLeft,
  Download,
  CreditCard,
} from "lucide-react";
import {
  Badge,
  Button,
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  PageSpinner,
  PageError,
} from "@/presentation/primitives";
import { usePlatformInvoice } from "@/features/platform/billing/use-platform-billing";
import {
  formatCurrency,
  formatDate,
  formatPercent,
} from "@/presentation/formatters";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { SubscriptionInvoice } from "@hotel-erp/domain-types";

const STATUS_VARIANT = {
  pending: "warning",
  paid: "success",
  overdue: "danger",
  void: "muted",
} as const;

const STATUS_LABEL = {
  pending: "En attente de paiement",
  paid: "Payée",
  overdue: "En retard",
  void: "Annulée",
} as const;

/**
 * Vue plateforme détaillée d'une facture SaaS — `/platform/billing/invoices/[id]`.
 *
 * Affiche :
 *  - Header (n° facture, statut, plan lié, groupe)
 *  - Lignes de facturation (line_items)
 *  - Historique paiement (date d'émission, échéance, paiement)
 *  - Actions : télécharger PDF
 */
export default function PlatformInvoiceDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params.id;
  const { data, isLoading, error } = usePlatformInvoice(id);
  const invoice = (data?.data as unknown as SubscriptionInvoice | null) ?? null;

  if (isLoading) {
    return <PageSpinner label="Chargement de la facture…" />;
  }
  if (error) {
    return <PageError kind="load" description={friendlyApiMessage(error)} />;
  }
  if (!invoice) {
    return (
      <PageError
        kind="empty"
        title="Facture introuvable"
        description="Aucune facture ne correspond à cet identifiant."
      />
    );
  }

  const statusVariant =
    STATUS_VARIANT[invoice.status as keyof typeof STATUS_VARIANT] ?? "muted";
  const statusLabel =
    STATUS_LABEL[invoice.status as keyof typeof STATUS_LABEL] ?? invoice.status;

  const lineItems = Array.isArray(invoice.line_items) ? invoice.line_items : [];
  const taxPct =
    Number(invoice.subtotal ?? 0) > 0
      ? Math.round((Number(invoice.tax ?? 0) / Number(invoice.subtotal)) * 100)
      : 0;

  return (
    <div className="space-y-8">
      <Link
        href="/platform/billing/invoices"
        className="inline-flex items-center gap-1 text-sm text-ink-500 hover:text-ink-900"
      >
        <ArrowLeft className="h-4 w-4" /> Retour aux factures
      </Link>

      {/* ─── Header ─────────────────────────────────────────────── */}
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div className="min-w-0 flex-1">
          <div className="flex items-center gap-3">
            <h1 className="font-mono text-2xl font-medium tracking-tight text-ink-900">
              {invoice.number}
            </h1>
            <Badge variant={statusVariant}>{statusLabel}</Badge>
          </div>
          {invoice.group_name && (
            <p className="mt-1 text-sm text-ink-500">
              Groupe{" "}
              <Link
                href={invoice.group_id ? `/platform/groups/${invoice.group_id}` : "/platform/groups"}
                className="text-gold-700 hover:underline"
              >
                {invoice.group_name}
              </Link>
              {invoice.plan_name && <> · Plan {invoice.plan_name}</>}
            </p>
          )}
        </div>

        <Button
          variant="primary"
          leftIcon={<Download className="h-4 w-4" />}
          asChild
        >
          <a href={`/api/v1/platform/billing/invoices/${invoice.id}/pdf`} target="_blank" rel="noopener noreferrer">
            Télécharger le PDF
          </a>
        </Button>
      </div>

      {/* ─── Période et paiement ──────────────────────────────── */}
      <Card>
        <CardHeader>
          <CardTitle>Période et paiement</CardTitle>
        </CardHeader>
        <CardContent>
          <dl className="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div>
              <dt className="text-xs uppercase tracking-wider text-ink-500">Période</dt>
              <dd className="mt-1 text-sm text-ink-900">
                {invoice.period_start} → {invoice.period_end}
              </dd>
            </div>
            <div>
              <dt className="text-xs uppercase tracking-wider text-ink-500">Émise le</dt>
              <dd className="mt-1 text-sm text-ink-900">
                {invoice.issued_at ? formatDate(invoice.issued_at) : "—"}
              </dd>
            </div>
            <div>
              <dt className="text-xs uppercase tracking-wider text-ink-500">Échéance</dt>
              <dd className="mt-1 text-sm text-ink-900">
                {invoice.due_at ? formatDate(invoice.due_at) : "—"}
              </dd>
            </div>
            {invoice.paid_at && (
              <div>
                <dt className="text-xs uppercase tracking-wider text-ink-500">Payée le</dt>
                <dd className="mt-1 text-sm font-medium text-emerald-700">
                  {formatDate(invoice.paid_at)}
                  {invoice.payment_method && (
                    <span className="ml-2 font-mono text-xs text-ink-500">
                      ({invoice.payment_method})
                    </span>
                  )}
                </dd>
              </div>
            )}
          </dl>
        </CardContent>
      </Card>

      {/* ─── Lignes de facturation ────────────────────────────── */}
      <Card>
        <CardHeader>
          <CardTitle>Lignes</CardTitle>
        </CardHeader>
        <CardContent>
          {lineItems.length === 0 ? (
            <p className="text-sm italic text-ink-400">Aucune ligne.</p>
          ) : (
            <table className="w-full text-sm">
              <thead className="border-b border-ink-200">
                <tr className="text-left text-xs uppercase tracking-wider text-ink-500">
                  <th className="pb-2">Description</th>
                  <th className="pb-2 text-right">Quantité</th>
                  <th className="pb-2 text-right">PU</th>
                  <th className="pb-2 text-right">Total</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-ink-100">
                {lineItems.map((line, i) => (
                  <tr key={i}>
                    <td className="py-2">{line.label}</td>
                    <td className="py-2 text-right font-mono tabular-nums">
                      {line.quantity}
                    </td>
                    <td className="py-2 text-right font-mono tabular-nums">
                      {formatCurrency(Number(line.unit_price), invoice.currency)}
                    </td>
                    <td className="py-2 text-right font-mono tabular-nums">
                      {formatCurrency(Number(line.amount ?? line.total), invoice.currency)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </CardContent>
      </Card>

      {/* ─── Totaux ──────────────────────────────────────────── */}
      <Card>
        <CardContent className="space-y-2">
          <div className="flex items-center justify-between text-sm">
            <span className="text-ink-500">Sous-total HT</span>
            <span className="font-mono tabular-nums">
              {formatCurrency(Number(invoice.subtotal), invoice.currency)}
            </span>
          </div>
          <div className="flex items-center justify-between text-sm">
            <span className="text-ink-500">TVA ({taxPct}%)</span>
            <span className="font-mono tabular-nums">
              {formatCurrency(Number(invoice.tax), invoice.currency)}
            </span>
          </div>
          <div className="flex items-center justify-between border-t border-ink-200 pt-2 text-base font-medium">
            <span>Total TTC</span>
            <span className="font-mono tabular-nums">
              {formatCurrency(Number(invoice.total), invoice.currency)}
            </span>
          </div>
        </CardContent>
      </Card>
    </div>
  );
}
