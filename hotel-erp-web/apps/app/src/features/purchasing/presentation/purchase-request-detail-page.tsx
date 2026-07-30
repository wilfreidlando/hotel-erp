"use client";

import * as React from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery, useMutation } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  Button, Breadcrumbs, StatusBadge, PageHeader, DataTable,
} from "@/presentation/primitives";
import {
  formatCurrency, formatDate, formatDateTime,
  PURCHASE_REQUEST_STATUS_LABELS, purchaseRequestStatusVariant,
  UNIT_LABELS,
} from "@/presentation/formatters";
import {
  useApprovePurchaseRequest, useConvertPurchaseRequestToPo,
} from "@/features/purchasing/hooks";
import { useSuppliersQuery } from "@/features/purchasing/hooks";
import {
  ScrollText, CheckCircle2, ShoppingCart, ArrowRight,
} from "lucide-react";
import type { PurchaseRequest, Supplier, UUID } from "@hotel-erp/domain-types";

export function PurchaseRequestDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params?.id as UUID;
  const router = useRouter();
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";

  const request = useQuery<PurchaseRequest>({
    queryKey: ["purchase-request", id],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.purchasing.getPurchaseRequest(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });

  const suppliers = useSuppliersQuery({ establishment_id: establishmentId });
  const approve = useApprovePurchaseRequest();
  const convertToPo = useConvertPurchaseRequestToPo();

  const [selectedSupplierId, setSelectedSupplierId] = React.useState<string>("");

  const handleApprove = async () => {
    if (!confirm("Approuver cette demande d'achat ?")) return;
    await approve.mutateAsync(id);
  };

  const handleConvert = async () => {
    if (!selectedSupplierId) {
      alert("Sélectionnez un fournisseur avant de convertir en bon de commande.");
      return;
    }
    if (!confirm("Convertir cette demande en bon de commande ?")) return;
    const po = await convertToPo.mutateAsync({
      requestId: id,
      supplierId: selectedSupplierId,
    });
    router.push(`/purchasing/orders/${po.id}`);
  };

  const isLoading = request.isLoading;
  const pr = request.data;

  return (
    <main className="mx-auto max-w-5xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Approvisionnements", href: "/purchasing" },
          { label: "Demandes", href: "/purchasing/request" },
          { label: pr?.number ?? "..." },
        ]}
        className="mb-3"
      />

      {isLoading && <p className="text-sm text-ink-500">Chargement…</p>}

      {pr && (
        <>
          <PageHeader
            kicker="Demande d'achat"
            title={pr.number}
            description={`Créée le ${formatDate(pr.created_at)}`}
            actions={
              <StatusBadge
                label={PURCHASE_REQUEST_STATUS_LABELS[pr.status] ?? pr.status}
                variant={purchaseRequestStatusVariant(pr.status)}
                dot
              />
            }
          />

          {pr.justification && (
            <Card className="mb-6">
              <CardHeader>
                <CardTitle>Motif</CardTitle>
              </CardHeader>
              <CardContent>
                <p className="text-sm text-ink-700">{pr.justification}</p>
              </CardContent>
            </Card>
          )}

          <Card className="mb-6">
            <CardHeader>
              <CardTitle>Articles demandés</CardTitle>
              <CardDescription>
                {pr.lines.length} article{pr.lines.length > 1 ? "s" : ""} — Total estimé{" "}
                <strong>{formatCurrency(pr.total_estimated, pr.currency)}</strong>
              </CardDescription>
            </CardHeader>
            <CardContent>
              <DataTable
                rowKey={(r) => r.id}
                rows={pr.lines}
                columns={[
                  {
                    key: "description",
                    header: "Article",
                    cell: (row) => (
                      <div>
                        <p className="font-medium text-ink-900">{row.description}</p>
                        {row.notes && <p className="text-xs text-ink-500">{row.notes}</p>}
                      </div>
                    ),
                  },
                  {
                    key: "qty",
                    header: "Quantité",
                    align: "right",
                    cell: (row) => (
                      <span className="text-sm">{row.quantity} {UNIT_LABELS[row.unit]}</span>
                    ),
                  },
                  {
                    key: "cost",
                    header: "Coût unitaire",
                    align: "right",
                    cell: (row) => formatCurrency(row.estimated_unit_cost, pr.currency),
                  },
                  {
                    key: "total",
                    header: "Total",
                    align: "right",
                    cell: (row) => (
                      <span className="font-medium text-ink-900">
                        {formatCurrency(row.estimated_total, pr.currency)}
                      </span>
                    ),
                  },
                ]}
              />
            </CardContent>
          </Card>

          {/* Actions */}
          {pr.status === "PENDING_APPROVAL" && (
            <Card className="mb-6">
              <CardHeader>
                <CardTitle>Valider la demande</CardTitle>
                <CardDescription>
                  Approuver cette demande la rend éligible à la conversion en bon de commande.
                </CardDescription>
              </CardHeader>
              <CardContent>
                <Button onClick={handleApprove} disabled={approve.isPending} variant="primary">
                  <CheckCircle2 className="mr-2 h-4 w-4" />
                  Approuver
                </Button>
              </CardContent>
            </Card>
          )}

          {pr.status === "APPROVED" && (
            <Card variant="gold">
              <CardHeader>
                <CardTitle>Convertir en bon de commande</CardTitle>
                <CardDescription>
                  Sélectionnez le fournisseur retenu puis créez le bon de commande.
                </CardDescription>
              </CardHeader>
              <CardContent>
                <div className="flex flex-col gap-3 md:flex-row md:items-end">
                  <div className="flex-1">
                    <label className="mb-2 block text-sm font-medium text-ink-700">
                      Fournisseur
                    </label>
                    <select
                      value={selectedSupplierId}
                      onChange={(e) => setSelectedSupplierId(e.target.value)}
                      className="w-full rounded-md border border-ink-200 px-3 py-2 text-sm"
                    >
                      <option value="">— Choisir un fournisseur —</option>
                      {suppliers.data?.data?.map((s: Supplier) => (
                        <option key={s.id} value={s.id}>
                          {s.name} ({s.code}) — {s.payment_terms_days}j
                        </option>
                      ))}
                    </select>
                  </div>
                  <Button
                    onClick={handleConvert}
                    disabled={!selectedSupplierId || convertToPo.isPending}
                    variant="primary"
                  >
                    <ShoppingCart className="mr-2 h-4 w-4" />
                    Créer le bon de commande
                    <ArrowRight className="ml-2 h-4 w-4" />
                  </Button>
                </div>
              </CardContent>
            </Card>
          )}

          {pr.status === "CONVERTED" && (
            <Card className="mb-6">
              <CardContent>
                <div className="flex items-center gap-3">
                  <CheckCircle2 className="h-5 w-5 text-emerald-700" />
                  <p className="text-sm text-ink-700">
                    Demande transformée en bon de commande.
                  </p>
                </div>
              </CardContent>
            </Card>
          )}
        </>
      )}
    </main>
  );
}
