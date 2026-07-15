"use client";

import { useParams } from "next/navigation";
import { useTranslations } from "next-intl";
import Link from "next/link";
import { ArrowLeft } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { TerminalStatusBadge } from "@/components/terminals";
import { useTerminal } from "@/hooks/queries/use-terminals";
import { formatDateTime } from "@/lib/utils";

export default function TerminalDetailPage() {
  const t = useTranslations("terminal.list");
  const tc = useTranslations("common");
  const params = useParams<{ id: string }>();
  const { data, isLoading, error } = useTerminal(params.id);
  const terminal = data?.data;

  if (isLoading) return <div className="container-page"><PageSpinner /></div>;
  if (error || !terminal) {
    return (
      <div className="container-page">
        <EmptyState variant="error" title={tc("error")} description={error?.message ?? "Not found"} />
      </div>
    );
  }

  return (
    <div className="container-page space-y-6">
      <div className="flex items-center gap-2">
        <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
          <Link href="/terminals">
            <ArrowLeft className="h-4 w-4" />
          </Link>
        </Button>
        <div className="flex-1">
          <h1 className="text-2xl font-semibold text-gray-900">{terminal.name}</h1>
          <p className="text-sm text-gray-500">Type: {terminal.type}</p>
        </div>
        <TerminalStatusBadge status={terminal.status} />
      </div>
      <Card>
        <CardHeader>
          <CardTitle>Informations</CardTitle>
        </CardHeader>
        <CardContent>
          <dl className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Row label="Plateforme" value={terminal.platform ?? "—"} />
            <Row label="Version" value={terminal.app_version ?? "—"} />
            <Row label="Dernier contact" value={terminal.last_seen_at ? formatDateTime(terminal.last_seen_at) : "—"} />
            <Row label="Révoqué le" value={terminal.revoked_at ? formatDateTime(terminal.revoked_at) : "—"} />
            <Row label="Motif révocation" value={terminal.revocation_reason ?? "—"} className="sm:col-span-2" />
            <Row label="Enregistré le" value={terminal.registered_at ? formatDateTime(terminal.registered_at) : "—"} />
            <Row label="Créé le" value={formatDateTime(terminal.created_at)} />
          </dl>
        </CardContent>
      </Card>
    </div>
  );
}

function Row({ label, value, className }: { label: string; value: React.ReactNode; className?: string }) {
  return (
    <div className={className}>
      <dt className="text-xs uppercase tracking-wide text-gray-500">{label}</dt>
      <dd className="mt-0.5 text-sm text-gray-900">{value}</dd>
    </div>
  );
}
