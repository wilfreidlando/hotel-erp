"use client";

/**
 * M39 — Widget de quota de stockage (informatif).
 *
 * Affiche la consommation actuelle de l'établissement : nombre de
 * documents, taille totale, décomposition par catégorie. **Informatif
 * uniquement** : aucune action n'est proposée, le quota n'est jamais
 * bloquant (décision porteur produit 19 août 2026).
 *
 * Le widget s'affiche si l'utilisateur a la permission
 * `establishment.document.list`. Sinon, il est null.
 */

import * as React from "react";
import { useStorageQuota } from "../hooks";
import { useHasPermission } from "@/application/rbac/usePermission";
import { Card } from "@/presentation/primitives";
import { Spinner } from "@/presentation/primitives";
import type { UUID } from "@hotel-erp/domain-types";

interface DocumentQuotaWidgetProps {
  establishmentId: UUID | null | undefined;
}

function formatBytes(bytes: number): string {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} Ko`;
  if (bytes < 1024 * 1024 * 1024) return `${(bytes / 1024 / 1024).toFixed(1)} Mo`;
  return `${(bytes / 1024 / 1024 / 1024).toFixed(2)} Go`;
}

export function DocumentQuotaWidget({ establishmentId }: DocumentQuotaWidgetProps) {
  const canList = useHasPermission("establishment.document.list");
  const { data, isLoading, error } = useStorageQuota(establishmentId);

  if (!canList) {
    return null;
  }

  if (isLoading) {
    return (
      <Card title="Stockage documentaire">
        <div className="flex items-center gap-2 text-sm text-ink-600">
          <Spinner size={16} /> Chargement…
        </div>
      </Card>
    );
  }

  if (error || !data) {
    return (
      <Card title="Stockage documentaire">
        <div className="text-sm text-ruby-700">
          Quota indisponible. Réessayez plus tard.
        </div>
      </Card>
    );
  }

  return (
    <Card title="Stockage documentaire">
      <div className="grid grid-cols-3 gap-4">
        <div>
          <div className="text-xs text-ink-500">Documents</div>
          <div className="text-2xl font-semibold text-ink-900">
            {data.document_count}
          </div>
        </div>
        <div>
          <div className="text-xs text-ink-500">Versions</div>
          <div className="text-2xl font-semibold text-ink-900">
            {data.version_count}
          </div>
        </div>
        <div>
          <div className="text-xs text-ink-500">Stockage total</div>
          <div className="text-2xl font-semibold text-ink-900">
            {formatBytes(data.total_bytes)}
          </div>
        </div>
      </div>

      {data.by_category.length > 0 && (
        <div className="mt-4">
          <div className="text-xs text-ink-500 mb-2">Par catégorie</div>
          <table className="w-full text-sm">
            <tbody>
              {data.by_category.map((row) => (
                <tr key={row.code} className="border-t border-ink-100">
                  <td className="py-1.5 text-ink-700">{row.label}</td>
                  <td className="py-1.5 text-right text-ink-900">
                    {row.document_count}
                  </td>
                  <td className="py-1.5 text-right text-ink-600">
                    {formatBytes(row.bytes)}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      <div className="mt-3 text-xs text-ink-500">
        Le quota est <strong>informatif</strong> — aucune création
        n'est refusée pour dépassement. Le compteur est mis à jour à
        chaque dépose.
      </div>
    </Card>
  );
}