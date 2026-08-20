"use client";

import * as React from "react";
import { Building2, Check, X } from "lucide-react";
import {
  PageHeader,
  Card,
  PageSpinner,
  EmptyState,
  Badge,
  Button,
  Modal,
  ModalBody,
  ModalFooter,
  DataTable,
  PageError,
} from "@/presentation/primitives";
import {
  usePendingValidationEstablishments,
  useValidateEstablishment,
  useRejectEstablishment,
} from "@/features/platform/use-platform";
import type { PlatformTenant } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";

/**
 * SA-É2 (SA-10, SA-11) — file de validation des établissements.
 *
 * Tout établissement au-delà du premier d'un groupe naît en attente
 * (SA-10). Le Super administrateur approuve ou refuse ; un refus
 * exige un motif (SA-11 — « un refus silencieux est un défaut »).
 */
export default function PlatformEstablishmentValidationPage() {
  const { data, isLoading, error } = usePendingValidationEstablishments();
  const validate = useValidateEstablishment();
  const [rejectTarget, setRejectTarget] = React.useState<PlatformTenant | null>(null);

  const items = (data?.data ?? []) as PlatformTenant[];

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Clients"
        title="File de validation"
        description="Établissements créés au-delà du premier d'un groupe, en attente d'approbation avant mise en exploitation (SA-10)."
      />

      {isLoading && <PageSpinner label="Chargement de la file de validation…" />}
      {error && (
        <PageError kind="load" description={friendlyApiMessage(error.message)} />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          icon={<Building2 className="h-6 w-6" />}
          title="Aucun établissement en attente"
          description="Tous les établissements créés à ce jour ont été validés ou refusés."
        />
      )}
      {!isLoading && !error && items.length > 0 && (
        <Card>
          <DataTable<PlatformTenant>
            rowKey={(est) => est.id}
            rows={items}
            columns={[
              {
                key: "name",
                header: "Établissement",
                cell: (est) => (
                  <div>
                    <p className="font-medium text-ink-900">{est.name}</p>
                    <p className="mt-0.5 text-xs text-ink-500">
                      {est.country_code ?? "—"}
                      {est.currency ? ` · ${est.currency}` : ""}
                    </p>
                  </div>
                ),
              },
              {
                key: "group",
                header: "Groupe",
                cell: (est) => (
                  <span className="text-sm text-ink-700">{est.group_name ?? "—"}</span>
                ),
              },
              {
                key: "status",
                header: "Statut",
                width: "140px",
                cell: () => <Badge variant="warning">En attente</Badge>,
              },
              {
                key: "created_at",
                header: "Demandé le",
                width: "160px",
                cell: (est) => (
                  <span className="font-mono text-xs text-ink-700">
                    {new Date(est.created_at).toLocaleDateString("fr-FR")}
                  </span>
                ),
              },
              {
                key: "actions",
                header: "Actions",
                align: "right",
                width: "220px",
                cell: (est) => (
                  <div className="flex justify-end gap-2">
                    <Button
                      variant="outline"
                      size="sm"
                      onClick={() => setRejectTarget(est)}
                      disabled={validate.isPending}
                    >
                      <X className="mr-1.5 h-3.5 w-3.5" />
                      Refuser
                    </Button>
                    <Button
                      size="sm"
                      onClick={() => validate.mutate(est.id)}
                      isLoading={validate.isPending}
                    >
                      <Check className="mr-1.5 h-3.5 w-3.5" />
                      Valider
                    </Button>
                  </div>
                ),
              },
            ]}
          />
        </Card>
      )}

      <RejectEstablishmentModal
        establishment={rejectTarget}
        onClose={() => setRejectTarget(null)}
      />
    </div>
  );
}

function RejectEstablishmentModal({
  establishment,
  onClose,
}: {
  establishment: PlatformTenant | null;
  onClose: () => void;
}) {
  const [reason, setReason] = React.useState("");
  const reject = useRejectEstablishment();

  React.useEffect(() => {
    if (establishment) setReason("");
  }, [establishment]);

  const handleReject = async (): Promise<void> => {
    if (!establishment || reason.trim().length < 3) return;
    await reject.mutateAsync({ id: establishment.id, reason: reason.trim() });
    onClose();
  };

  return (
    <Modal
      open={!!establishment}
      onClose={onClose}
      title={establishment ? `Refuser « ${establishment.name} »` : ""}
      description="Le motif est transmis au groupe — un refus silencieux n'est pas autorisé (SA-11)."
    >
      <ModalBody>
        <label className="block text-sm font-medium text-ink-700" htmlFor="reject-reason">
          Motif du refus
        </label>
        <textarea
          id="reject-reason"
          value={reason}
          onChange={(e) => setReason(e.target.value)}
          rows={4}
          minLength={3}
          maxLength={512}
          placeholder="Ex. : documents justificatifs manquants, informations incohérentes…"
          className="mt-2 w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm placeholder:text-ink-400 focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20"
        />
      </ModalBody>
      <ModalFooter>
        <Button variant="outline" onClick={onClose} disabled={reject.isPending}>
          Annuler
        </Button>
        <Button
          variant="destructive"
          onClick={handleReject}
          disabled={reason.trim().length < 3}
          isLoading={reject.isPending}
        >
          Confirmer le refus
        </Button>
      </ModalFooter>
    </Modal>
  );
}
