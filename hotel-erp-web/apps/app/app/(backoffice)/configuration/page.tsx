"use client";

import * as React from "react";
import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { Settings, FileText, Percent, Calendar } from "lucide-react";
import {
  PageHeader,
  Card,
  CardHeader,
  CardTitle,
  CardDescription,
  CardContent,
  PageSpinner,
  Badge,
} from "@/presentation/primitives";

/**
 * Configuration hub — surfaces a tile per policy family and the
 * document-sequences registry. The backend exposes these as
 * `/configuration/policies/{type}` and `/configuration/document-sequences`.
 *
 * Each tile is intentionally a stub — the full editor lands in a
 * later iteration. For V1, this is enough to prove the wiring.
 */
const POLICY_FAMILIES = [
  { type: "cancellation", label: "Politique d'annulation", icon: <Calendar className="h-4 w-4" /> },
  { type: "guarantee", label: "Garantie", icon: <Settings className="h-4 w-4" /> },
  { type: "deposit", label: "Acompte", icon: <Percent className="h-4 w-4" /> },
  { type: "no_show", label: "No-show", icon: <Calendar className="h-4 w-4" /> },
  { type: "modification", label: "Modification", icon: <Settings className="h-4 w-4" /> },
  { type: "children", label: "Politique enfants", icon: <Settings className="h-4 w-4" /> },
];

export default function ConfigurationPage() {
  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 6"
        title="Configuration"
        description="Politiques tarifaires, numérotation des documents, taxes et périodes tarifaires — le socle métier de votre établissement."
      />

      <section>
        <h2 className="mb-4 font-display text-2xl text-ink-900">Politiques</h2>
        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
          {POLICY_FAMILIES.map((p) => (
            <Card key={p.type} className="transition-shadow hover:shadow-elevated">
              <CardHeader>
                <div className="flex items-start justify-between">
                  <div className="flex items-center gap-3">
                    <div className="flex h-9 w-9 items-center justify-center rounded-md bg-canvas-subtle text-ink-700">
                      {p.icon}
                    </div>
                    <div>
                      <CardTitle>{p.label}</CardTitle>
                      <CardDescription>
                        Règles {p.type} appliquées aux réservations
                      </CardDescription>
                    </div>
                  </div>
                  <Badge variant="muted">{p.type}</Badge>
                </div>
              </CardHeader>
              <CardContent>
                <PolicySummary type={p.type} />
              </CardContent>
            </Card>
          ))}
        </div>
      </section>

      <section>
        <h2 className="mb-4 font-display text-2xl text-ink-900">Numérotation des documents</h2>
        <DocumentSequences />
      </section>
    </div>
  );
}

function PolicySummary({ type }: { type: string }) {
  const { session } = useSessionContext();
  const { data, isLoading } = useQuery({
    queryKey: ["configuration", "policies", type],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.configuration.listPolicies({ type: type as "cancellation" });
    },
    enabled: !!session,
  });

  if (isLoading) return <PageSpinner />;

  const count = (data as { data?: unknown[] })?.data?.length ?? 0;
  return (
    <div className="flex items-center justify-between text-sm">
      <span className="text-ink-500">
        <span className="font-mono tabular-nums text-ink-900">{count}</span> règle{count > 1 ? "s" : ""} active{count > 1 ? "s" : ""}
      </span>
      <button type="button" className="text-xs font-medium text-gold-700 hover:text-gold-800">
        Configurer →
      </button>
    </div>
  );
}

function DocumentSequences() {
  const { session } = useSessionContext();
  const { data, isLoading } = useQuery({
    queryKey: ["configuration", "document-sequences"],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.configuration.listDocumentSequences();
    },
    enabled: !!session,
  });

  if (isLoading) return <PageSpinner />;

  const items = ((data as { data?: Array<{ id: string; document_type: string; prefix?: string; next_value: number; reset_period: string }> })?.data) ?? [];

  return (
    <Card>
      {items.length === 0 ? (
        <CardContent>
          <p className="py-8 text-center text-sm italic text-ink-400">
            Aucune numérotation configurée. Créez-en une pour démarrer.
          </p>
        </CardContent>
      ) : (
        <table className="w-full">
          <thead>
            <tr className="border-b border-ink-100">
              <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                Type
              </th>
              <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                Préfixe
              </th>
              <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                Prochain
              </th>
              <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                Réinitialisation
              </th>
            </tr>
          </thead>
          <tbody className="divide-y divide-ink-100">
            {items.map((s) => (
              <tr key={s.id} className="hover:bg-canvas-subtle/60">
                <td className="px-6 py-4">
                  <span className="inline-flex items-center gap-2 text-sm text-ink-900">
                    <FileText className="h-4 w-4 text-ink-400" />
                    {s.document_type}
                  </span>
                </td>
                <td className="px-6 py-4 font-mono text-xs text-ink-700">{s.prefix ?? "—"}</td>
                <td className="px-6 py-4 text-right font-mono text-sm tabular-nums text-ink-900">
                  {s.next_value}
                </td>
                <td className="px-6 py-4 text-sm text-ink-500">{s.reset_period}</td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </Card>
  );
}
