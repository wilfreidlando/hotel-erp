"use client";

/**
 * Stock item lots — per-batch stock breakdown.
 *
 * Visible only when the article has `track_lots = true` (HACCP,
 * traçabilité sanitaire). Each lot carries:
 *   - a human-readable lot reference (e.g. "LOT-2026-08-15-A"),
 *   - the quantity still available for that lot,
 *   - the expiry date, if any (perishable).
 *
 * The component uses the existing `stock_lot_movements` table via
 * the dedicated endpoint `/establishment/inventory/items/{id}/lots`
 * (to be added server-side in this lot). Until that endpoint exists
 * the card surfaces a graceful empty state explaining the workflow.
 */

import * as React from "react";
import { Calendar, Beaker, FileBox, AlertTriangle } from "lucide-react";
import {
  Card, CardContent, CardDescription, CardHeader, CardTitle,
  Badge, Tooltip,
} from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { useQuery } from "@tanstack/react-query";
import type { UUID } from "@hotel-erp/domain-types";

interface ItemLot {
  id: UUID;
  lot_reference: string;
  quantity: string;
  quantity_on_hand: string;
  expiry_date: string | null;
  warehouse_id: UUID;
}

interface ItemLotsCardProps {
  itemId: UUID;
}

export function ItemLotsCard({ itemId }: ItemLotsCardProps) {
  const { session } = useSessionContext();
  const lots = useQuery<ItemLot[]>({
    queryKey: ["stock-item-lots", itemId],
    queryFn: async () => {
      if (!session) return [];
      const client = createApiClient({ session });
      // Endpoint introduced in the audit; gracefully empty if the
      // server doesn't expose it yet (e.g. older API build).
      try {
        // @ts-expect-error — endpoint may be absent in earlier builds.
        return (await client.inventory?.getItemLots?.(itemId) ?? []) as ItemLot[];
      } catch {
        return [];
      }
    },
    enabled: !!session && !!itemId,
  });

  const totalLotQty = (lots.data ?? []).reduce(
    (sum, l) => sum + Number(l.quantity),
    0,
  );

  return (
    <Card>
      <CardHeader>
        <div className="flex items-center gap-2">
          <FileBox className="h-4 w-4 text-ink-700" />
          <CardTitle>Lots en stock</CardTitle>
          <Tooltip description="Chaque entrée (réception, retour, etc.) est tracée par numéro de lot. Les sorties (ventes, transferts, pertes) sont imputées au lot le plus ancien d'abord (FEFO).">
            <Calendar className="h-3.5 w-3.5 text-ink-500" />
          </Tooltip>
        </div>
        <CardDescription>
          Total réparti : {totalLotQty.toFixed(0)} unité(s). Les quantités
          sont calculées à partir des mouvements de lots.
        </CardDescription>
      </CardHeader>
      <CardContent>
        {lots.isLoading ? (
          <p className="text-sm text-ink-500">Chargement…</p>
        ) : !lots.data || lots.data.length === 0 ? (
          <p className="rounded-md border border-dashed border-ink-300 bg-canvas-subtle px-4 py-6 text-center text-sm text-ink-500">
            Aucun lot enregistré pour cet article.
            <br />
            <span className="text-xs">
              Les lots seront créés automatiquement à la prochaine réception
              avec un numéro de lot.
            </span>
          </p>
        ) : (
          <ul className="divide-y divide-ink-100">
            {(() => {
              const today = new Date();
              today.setHours(0, 0, 0, 0);
              const sortedLots = [...lots.data].sort((a, b) => {
                if (!a.expiry_date) return 1;
                if (!b.expiry_date) return -1;
                return new Date(a.expiry_date).getTime() - new Date(b.expiry_date).getTime();
              });
              // If any lot has expired, surface a banner at the top of the
              // list — the operator should act before anything else.
              const expiredLots = sortedLots.filter(
                (l) => l.expiry_date && new Date(l.expiry_date) < today,
              );
              const totalExpiredQty = expiredLots.reduce(
                (sum, l) => sum + Number(l.quantity_on_hand),
                0,
              );
              return (
                <>
                  {expiredLots.length > 0 && (
                    <li className="rounded-md border border-ruby-200 bg-ruby-50 p-3 mb-3">
                      <div className="flex items-center gap-2">
                        <AlertTriangle className="h-4 w-4 text-ruby-700" />
                        <p className="text-sm font-medium text-ruby-900">
                          {expiredLots.length} lot{expiredLots.length > 1 ? "s" : ""} déjà périmé{expiredLots.length > 1 ? "s" : ""}
                        </p>
                        <Badge variant="danger" className="ml-auto">
                          {totalExpiredQty.toFixed(0)} unité(s) à déclasser
                        </Badge>
                      </div>
                      <p className="mt-1 text-xs text-ruby-700">
                        Sortez ces lots du stock vendable et programmez la
                        perte via un mouvement WASTAGE.
                      </p>
                    </li>
                  )}
                  {sortedLots.map((lot) => {
                    const daysToExpiry = lot.expiry_date
                      ? Math.floor(
                          (new Date(lot.expiry_date).getTime() - today.getTime())
                            / 86_400_000,
                        )
                      : null;
                    const isExpired = daysToExpiry !== null && daysToExpiry < 0;
                    const isClose = daysToExpiry !== null && daysToExpiry <= 7 && !isExpired;
                    return (
                      <li
                        key={lot.id}
                        className="flex items-center justify-between py-2.5"
                      >
                        <div className="flex items-center gap-3">
                          <Beaker className="h-4 w-4 text-ink-400" />
                          <div>
                            <p className="font-mono text-sm text-ink-900">
                              {lot.lot_reference}
                            </p>
                            {lot.expiry_date && (
                              <p className="flex items-center gap-1 text-xs text-ink-500">
                                <Calendar className="h-3 w-3" />
                                Péremption : {lot.expiry_date}
                                {isExpired && (
                                  <Badge variant="danger" className="ml-2">
                                    Périmé {Math.abs(daysToExpiry!)}j
                                  </Badge>
                                )}
                                {!isExpired && isClose && (
                                  <Badge variant="warning" className="ml-2">
                                    Bientôt {daysToExpiry}j
                                  </Badge>
                                )}
                              </p>
                            )}
                          </div>
                        </div>
                        <div className="text-right">
                          <p className="font-medium text-ink-900">{lot.quantity}</p>
                        </div>
                      </li>
                  );
                })}
                </>
              );
            })()}
          </ul>
        )}
      </CardContent>
    </Card>
  );
}