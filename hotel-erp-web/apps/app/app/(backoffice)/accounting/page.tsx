"use client";

/**
 * M32 — Comptabilité (back-office).
 *
 * Sprint C4 — three cohesive tabs:
 *   1. Plan comptable  — PCG treeview, expandable per account.
 *   2. Grand livre    — entries filtered by account + period.
 *   3. Balance        — debit / credit / balance per account.
 *
 * The FEC export button calls the backend endpoint directly and
 * triggers a browser download (text/plain attachment).
 */
import * as React from "react";
import { useQuery, useMutation } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import { useHasPermission } from "@/application/rbac/usePermission";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { formatCurrency } from "@/presentation/formatters";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  PageHeader, Button, Badge, Input, Select, PageSpinner, EmptyState,
  Breadcrumbs, useToast, PageError,
} from "@/presentation/primitives";
import {
  Building2, ChevronDown, ChevronRight, BookOpen, Download,
  Layers, AlertCircle, BookOpenCheck, FileDown, Calculator,
} from "lucide-react";
import type {
  AccountType, ChartOfAccountDTO, TrialBalanceRow,
  AccountingEntryDTO,
} from "@hotel-erp/api-client/modules/accounting";

const TYPE_VARIANT: Record<AccountType, "info" | "success" | "warning" | "danger" | "gold" | "muted"> = {
  ASSET: "info",
  LIABILITY: "warning",
  INCOME: "success",
  EXPENSE: "danger",
  EQUITY: "gold",
};

const TYPE_LABEL: Record<AccountType, string> = {
  ASSET: "Actif",
  LIABILITY: "Passif",
  INCOME: "Produit",
  EXPENSE: "Charge",
  EQUITY: "Capitaux propres",
};

type Tab = "chart" | "ledger" | "balance";

export default function AccountingPage() {
  const [tab, setTab] = React.useState<Tab>("chart");
  const { session } = useSessionContext();
  const canRead = useHasPermission("establishment.accounting.read");
  const canExportFec = useHasPermission("establishment.accounting.export_fec");

  if (!canRead) {
    return (
      <PageError
        kind="denied"
        title="Vous n'avez pas accès à la comptabilité"
        description="Cette section est réservée au comptable et à la direction financière. Voyez votre responsable si vous pensez qu'il s'agit d'une erreur."
      />
    );
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Comptabilité générale"
        description="Plan comptable général (PCG), grand livre, balance et lettrage. Export FEC pour la déclaration fiscale."
        actions={
          canExportFec ? <FecDownloadButton fiscalYear={new Date().getFullYear()} /> : undefined
        }
      />

      <div className="flex items-center gap-2">
        {(["chart", "ledger", "balance"] as const).map((t) => (
          <button
            key={t}
            type="button"
            onClick={() => setTab(t)}
            className={
              tab === t
                ? "rounded-full bg-ink-900 px-3 py-1.5 text-xs font-medium text-white"
                : "rounded-full border border-ink-200 bg-canvas px-3 py-1.5 text-xs font-medium text-ink-500 transition-colors hover:border-ink-300 hover:text-ink-900"
            }
          >
            {t === "chart"
              ? "Plan comptable"
              : t === "ledger"
                ? "Grand livre"
                : "Balance"}
          </button>
        ))}
      </div>

      {session && tab === "chart" && <ChartTab />}
      {session && tab === "ledger" && <LedgerTab />}
      {session && tab === "balance" && <BalanceTab />}
    </div>
  );
}

function ChartTab() {
  const { session } = useSessionContext();

  const chart = useQuery({
    queryKey: ["accounting", "chart-of-accounts"],
    enabled: !!session,
    queryFn: async (): Promise<ChartOfAccountDTO[]> => {
      if (!session) return [];
      const client = createApiClient({ session });
      const res = await client.accounting.chartOfAccounts();
      return res.data ?? [];
    },
  });

  if (chart.isLoading) return <PageSpinner label="Chargement du plan comptable…" />;

  if (chart.isError) {
    return (
      <PageError
        kind="load"
        description={friendlyApiMessage(chart.error, "le chargement du plan comptable")}
        onRetry={() => chart.refetch()}
      />
    );
  }

  const accounts = chart.data ?? [];
  // Build the tree: top-level = no parent. Children = accounts where
  // parent_id = current id.
  const childrenOf = (id: string | null) =>
    accounts.filter((a) => a.parent_id === id);
  const roots = childrenOf(null);

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2">
          <BookOpen className="h-4 w-4 text-gold-600" />
          Plan comptable général
        </CardTitle>
        <CardDescription>
          {accounts.length} comptes — French PCG (sélection des classes 1 à 7).
        </CardDescription>
      </CardHeader>
      <CardContent>
        {roots.length === 0 ? (
          <EmptyState
            icon={<BookOpen className="h-6 w-6" />}
            title="Aucun compte"
            description="Exécutez le seeder ChartOfAccountsSeeder pour initialiser le PCG."
          />
        ) : (
          <ul className="space-y-1">
            {roots.map((r) => (
              <AccountNode key={r.id} account={r} children={childrenOf(r.id)} childrenOf={childrenOf} />
            ))}
          </ul>
        )}
      </CardContent>
    </Card>
  );
}

function AccountNode({
  account,
  children,
  childrenOf,
}: {
  account: ChartOfAccountDTO;
  children: ChartOfAccountDTO[];
  childrenOf: (id: string | null) => ChartOfAccountDTO[];
}) {
  const [open, setOpen] = React.useState(false);
  return (
    <li>
      <button
        type="button"
        onClick={() => setOpen(!open)}
        className="flex w-full items-center gap-2 rounded-md px-2 py-1 text-left hover:bg-canvas-subtle/40"
      >
        {children.length > 0 ? (
          open ? (
            <ChevronDown className="h-3 w-3 text-ink-400" />
          ) : (
            <ChevronRight className="h-3 w-3 text-ink-400" />
          )
        ) : (
          <span className="w-3" />
        )}
        <span className="font-mono text-xs uppercase tracking-wider text-ink-500">
          {account.code}
        </span>
        <span className="text-sm">{account.label}</span>
        <Badge variant={TYPE_VARIANT[account.type]}>
          {TYPE_LABEL[account.type]}
        </Badge>
      </button>
      {open && children.length > 0 && (
        <ul className="ml-6 mt-1 space-y-1 border-l border-ink-100 pl-3">
          {children.map((c) => (
            <AccountNode
              key={c.id}
              account={c}
              children={childrenOf(c.id)}
              childrenOf={childrenOf}
            />
          ))}
        </ul>
      )}
    </li>
  );
}

function LedgerTab() {
  const { session } = useSessionContext();
  const toast = useToast();
  const canPost = useHasPermission("establishment.accounting.post");
  // Chantier 3 (23 août 2026) — M8-É2/M30-14 : le nombre de décimales
  // est une propriété de la devise, jamais la constante 2 (le franc
  // CFA n'a pas de sous-unité). `AccountingEntryDTO` ne porte pas sa
  // propre devise ; la comptabilité d'un établissement suit sa devise
  // de base, même mécanisme que `check-out-sheet.tsx`/`billing-page.tsx`.
  const currency = useCurrencyConversion().base;
  const [accountCode, setAccountCode] = React.useState<string>("");
  const [fiscalYear, setFiscalYear] = React.useState<number>(new Date().getFullYear());

  const entries = useQuery({
    queryKey: ["accounting", "ledger", accountCode, fiscalYear],
    enabled: !!session && !!accountCode,
    queryFn: async (): Promise<AccountingEntryDTO[]> => {
      if (!session) return [];
      const client = createApiClient({ session });
      const res = await client.accounting.generalLedger({
        account_code: accountCode,
        fiscal_year: fiscalYear,
      });
      return res.data ?? [];
    },
  });

  const lettrage = useMutation({
    mutationFn: async () => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      return client.accounting.lettrage(accountCode);
    },
    onSuccess: (res) => {
      toast.success(`${res.data?.length ?? 0} lettrage(s) créé(s).`);
    },
    onError: (err) => {
      toast.error(friendlyApiMessage(err, "le lettrage"));
    },
  });

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2">
          <Layers className="h-4 w-4 text-gold-600" />
          Grand livre
        </CardTitle>
        <CardDescription>
          Écritures comptables filtrées par compte + exercice fiscal.
        </CardDescription>
      </CardHeader>
      <CardContent>
        <div className="mb-4 flex flex-wrap items-center gap-2">
          <Input
            placeholder="Code compte (ex. 411, 706, 4457)"
            value={accountCode}
            onChange={(e) => setAccountCode(e.target.value)}
            className="w-64"
          />
          <Input
            type="number"
            value={fiscalYear}
            onChange={(e) => setFiscalYear(Number(e.target.value))}
            className="w-24"
          />
          <Button
            variant="primary"
            size="sm"
            onClick={() => entries.refetch()}
            disabled={!accountCode}
          >
            Charger
          </Button>
          {canPost && entries.data && entries.data.length > 0 && (
            <Button
              variant="outline"
              size="sm"
              onClick={() => lettrage.mutate()}
              isLoading={lettrage.isPending}
            >
              <BookOpenCheck className="mr-2 h-3.5 w-3.5" />
              Lettrer
            </Button>
          )}
        </div>

        {entries.isLoading && <PageSpinner label="Chargement du grand livre…" />}
        {entries.isError && (
          <PageError
            kind="load"
            description={friendlyApiMessage(entries.error, "le chargement du grand livre")}
            onRetry={() => entries.refetch()}
          />
        )}
        {entries.data && entries.data.length === 0 && accountCode && (
          <p className="text-sm text-ink-500">
            Aucune écriture sur le compte {accountCode} pour {fiscalYear}.
          </p>
        )}
        {entries.data && entries.data.length > 0 && (
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-ink-100 text-xs uppercase tracking-wider text-ink-500">
                <th className="px-3 py-2 text-left">Date</th>
                <th className="px-3 py-2 text-left">Libellé</th>
                <th className="px-3 py-2 text-right">Débit</th>
                <th className="px-3 py-2 text-right">Crédit</th>
              </tr>
            </thead>
            <tbody>
              {entries.data.map((e) => (
                <tr key={e.id} className="border-b border-ink-100/50">
                  <td className="px-3 py-2 font-mono text-xs text-ink-500">
                    {e.entry_date}
                  </td>
                  <td className="px-3 py-2">{e.label}</td>
                  <td className="px-3 py-2 text-right font-mono text-xs">
                    {e.debit_cents > 0 ? formatCurrency(e.debit_cents / 100, currency) : ""}
                  </td>
                  <td className="px-3 py-2 text-right font-mono text-xs">
                    {e.credit_cents > 0 ? formatCurrency(e.credit_cents / 100, currency) : ""}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </CardContent>
    </Card>
  );
}

function BalanceTab() {
  const { session } = useSessionContext();
  const currency = useCurrencyConversion().base;
  const [fiscalYear, setFiscalYear] = React.useState<number>(new Date().getFullYear());

  const balance = useQuery({
    queryKey: ["accounting", "trial-balance", fiscalYear],
    enabled: !!session,
    queryFn: async (): Promise<TrialBalanceRow[]> => {
      if (!session) return [];
      const client = createApiClient({ session });
      const res = await client.accounting.trialBalance({ fiscal_year: fiscalYear });
      return res.data ?? [];
    },
  });

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2">
          <Calculator className="h-4 w-4 text-gold-600" />
          Balance — exercice {fiscalYear}
        </CardTitle>
        <CardDescription>
          Solde par compte (débit − crédit). Σ doit équilibrer à zéro.
        </CardDescription>
      </CardHeader>
      <CardContent>
        <div className="mb-4 flex items-center gap-2">
          <Input
            type="number"
            value={fiscalYear}
            onChange={(e) => setFiscalYear(Number(e.target.value))}
            className="w-24"
          />
        </div>

        {balance.isLoading && <PageSpinner label="Calcul de la balance…" />}
        {balance.isError && (
          <PageError
            kind="load"
            description={friendlyApiMessage(balance.error, "le calcul de la balance")}
            onRetry={() => balance.refetch()}
          />
        )}
        {balance.data && balance.data.length === 0 && (
          <p className="text-sm text-ink-500">
            Aucune écriture pour {fiscalYear}.
          </p>
        )}
        {balance.data && balance.data.length > 0 && (
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-ink-100 text-xs uppercase tracking-wider text-ink-500">
                <th className="px-3 py-2 text-left">Compte</th>
                <th className="px-3 py-2 text-left">Libellé</th>
                <th className="px-3 py-2 text-right">Débit</th>
                <th className="px-3 py-2 text-right">Crédit</th>
                <th className="px-3 py-2 text-right">Solde</th>
              </tr>
            </thead>
            <tbody>
              {balance.data.map((row) => (
                <tr key={row.account_id} className="border-b border-ink-100/50">
                  <td className="px-3 py-2 font-mono text-xs">{row.account_code}</td>
                  <td className="px-3 py-2">{row.account_label}</td>
                  <td className="px-3 py-2 text-right font-mono text-xs">
                    {formatCurrency(row.debit_cents / 100, currency)}
                  </td>
                  <td className="px-3 py-2 text-right font-mono text-xs">
                    {formatCurrency(row.credit_cents / 100, currency)}
                  </td>
                  <td
                    className={`px-3 py-2 text-right font-mono text-xs ${
                      row.balance_cents > 0
                        ? "text-emerald-700"
                        : row.balance_cents < 0
                          ? "text-ruby-700"
                          : "text-ink-400"
                    }`}
                  >
                    {formatCurrency(row.balance_cents / 100, currency)}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </CardContent>
    </Card>
  );
}

function FecDownloadButton({ fiscalYear }: { fiscalYear: number }) {
  const { session } = useSessionContext();
  const toast = useToast();

  const handleDownload = () => {
    if (!session) return;
    const client = createApiClient({ session });
    const url = client.accounting.fecExportUrl({ fiscal_year: fiscalYear });
    window.open(url, "_blank");
    toast.success("Téléchargement FEC lancé.");
  };

  return (
    <Button variant="outline" onClick={handleDownload}>
      <FileDown className="mr-2 h-4 w-4" />
      Exporter FEC ({fiscalYear})
    </Button>
  );
}