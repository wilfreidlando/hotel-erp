"use client";

/**
 * M28 — Réclamations (back-office).
 *
 * Sprint C6 — operator dashboard. Shows overdue complaints first
 * (severity-coloured badge + SLA timer), with assign + resolve +
 * state-transition CTAs.
 */
import * as React from "react";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  PageHeader, Button, Badge, Select, Textarea, PageSpinner,
  EmptyState, useToast, Breadcrumbs,
} from "@/presentation/primitives";
import {
  AlertCircle, AlertTriangle, Clock, UserPlus, CheckCircle2,
  ListTodo,
} from "lucide-react";
import type {
  ComplaintDTO, ComplaintStatus, ComplaintSeverity,
} from "@hotel-erp/api-client/modules/reputation-complaint-bi";

const SEVERITY_VARIANT: Record<ComplaintSeverity, "info" | "warning" | "danger" | "muted"> = {
  LOW: "info",
  MEDIUM: "warning",
  HIGH: "danger",
  CRITICAL: "danger",
};

export default function ComplaintsPage() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  const [statusFilter, setStatusFilter] = React.useState<"">("");
  const [showOverdueOnly, setShowOverdueOnly] = React.useState<boolean>(true);
  const [resolveTarget, setResolveTarget] = React.useState<ComplaintDTO | null>(null);

  const complaints = useQuery({
    queryKey: ["complaints", "list", statusFilter, showOverdueOnly],
    enabled: !!session,
    queryFn: async (): Promise<ComplaintDTO[]> => {
      if (!session) return [];
      const client = createApiClient({ session });
      const res = await client.reputationComplaintBi.listComplaints({
        ...(statusFilter ? { status: statusFilter as ComplaintStatus } : {}),
        ...(showOverdueOnly ? { overdue: true } : {}),
      });
      return res.data ?? [];
    },
  });

  const transition = useMutation({
    mutationFn: async (input: { id: string; status: ComplaintStatus; notes?: string }) => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      return client.reputationComplaintBi.transitionComplaint(
        input.id,
        input.status,
        input.notes,
      );
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["complaints"] });
      toast.success("Statut mis à jour.");
    },
  });

  const resolve = useMutation({
    mutationFn: async (input: { id: string; notes: string }) => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      return client.reputationComplaintBi.resolveComplaint(input.id, input.notes);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["complaints"] });
      toast.success("Réclamation résolue.");
      setResolveTarget(null);
    },
  });

  return (
    <div className="space-y-6">
      <PageHeader
        kicker="Module 28"
        title="Réclamations"
        description="Plaintes client + workflow (OPEN → INVESTIGATING → RESOLVED → CLOSED). SLA par sévérité."
        actions={
          <div className="flex items-center gap-2">
            <Button
              variant={showOverdueOnly ? "primary" : "outline"}
              size="sm"
              onClick={() => setShowOverdueOnly(!showOverdueOnly)}
            >
              <AlertCircle className="mr-2 h-4 w-4" />
              En retard uniquement
            </Button>
            <Select
              value={statusFilter}
              onChange={(e) => setStatusFilter(e.target.value as "" | ComplaintStatus)}
              className="w-48"
            >
              <option value="">Tous statuts</option>
              <option value="OPEN">Ouvertes</option>
              <option value="INVESTIGATING">En cours</option>
              <option value="RESOLVED">Résolues</option>
              <option value="CLOSED">Fermées</option>
            </Select>
          </div>
        }
      />

      {complaints.isLoading && <PageSpinner label="Chargement des réclamations…" />}
      {complaints.data && complaints.data.length === 0 && (
        <EmptyState
          icon={<ListTodo className="h-6 w-6" />}
          title="Aucune réclamation"
          description="Aucune plainte client n'a été ouverte pour ce filtre."
        />
      )}
      {complaints.data && complaints.data.length > 0 && (
        <Card>
          <CardContent className="divide-y divide-ink-100 p-0">
            {complaints.data.map((c) => (
              <ComplaintRow
                key={c.id}
                complaint={c}
                onTransition={(status) => transition.mutate({ id: c.id, status })}
                onResolve={() => setResolveTarget(c)}
              />
            ))}
          </CardContent>
        </Card>
      )}

      {resolveTarget && (
        <ResolveSheet
          complaint={resolveTarget}
          onClose={() => setResolveTarget(null)}
          onSubmit={(notes) => resolve.mutate({ id: resolveTarget.id, notes })}
          pending={resolve.isPending}
        />
      )}
    </div>
  );
}

function ComplaintRow({
  complaint: c,
  onTransition,
  onResolve,
}: {
  complaint: ComplaintDTO;
  onTransition: (status: ComplaintStatus) => void;
  onResolve: () => void;
}) {
  return (
    <div className="px-6 py-4">
      <div className="flex items-start gap-4">
        <Badge variant={SEVERITY_VARIANT[complaint.severity]}>
          {complaint.severity_label}
        </Badge>
        <div className="min-w-0 flex-1">
          <div className="flex items-center gap-2">
            <span className="font-mono text-xs uppercase tracking-wider text-ink-500">
              {complaint.category}
            </span>
            {complaint.is_overdue && (
              <Badge variant="danger">
                <Clock className="mr-1 h-3 w-3" />
                En retard
              </Badge>
            )}
            <span className="ml-auto font-mono text-xs text-ink-400">
              SLA : {complaint.sla_deadline_at?.slice(0, 16).replace("T", " ")}
            </span>
          </div>
          <p className="mt-2 text-sm text-ink-700">{complaint.description}</p>
          {complaint.resolution_notes && (
            <div className="mt-3 rounded-md border-l-2 border-emerald-500 bg-emerald-50/30 px-3 py-2">
              <p className="text-[10px] font-medium uppercase tracking-wider text-emerald-700">
                Résolution
              </p>
              <p className="mt-1 text-sm text-ink-700">{complaint.resolution_notes}</p>
            </div>
          )}
        </div>
        <div className="flex shrink-0 flex-col gap-1">
          <span className="text-[10px] uppercase tracking-wider text-ink-400">
            {complaint.status_label}
          </span>
          {complaint.status === "OPEN" && (
            <Button
              variant="outline"
              size="sm"
              onClick={() => onTransition("INVESTIGATING")}
            >
              <UserPlus className="mr-1 h-3 w-3" />
              Investiguer
            </Button>
          )}
          {!complaint.is_terminal && (
            <Button
              variant="default"
              size="sm"
              onClick={onResolve}
            >
              <CheckCircle2 className="mr-1 h-3 w-3" />
              Résoudre
            </Button>
          )}
        </div>
      </div>
    </div>
  );
}

function ResolveSheet({
  complaint,
  onClose,
  onSubmit,
  pending,
}: {
  complaint: ComplaintDTO;
  onClose: () => void;
  onSubmit: (notes: string) => void;
  pending: boolean;
}) {
  const [notes, setNotes] = React.useState("");
  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-ink-950/40 p-4">
      <div className="w-full max-w-lg rounded-xl border border-ink-100 bg-canvas shadow-elevated">
        <div className="flex items-center justify-between border-b border-ink-100 px-5 py-3">
          <h3 className="font-display text-base text-ink-900">
            Résoudre la réclamation
          </h3>
          <button onClick={onClose} className="text-ink-400 hover:text-ink-900">
            ✕
          </button>
        </div>
        <div className="p-5">
          <p className="mb-2 text-xs font-medium uppercase tracking-wider text-ink-500">
            Notes de résolution
          </p>
          <textarea
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            placeholder="Cause identifiée, action prise, etc."
            rows={5}
            className="w-full rounded-md border border-ink-200 bg-canvas p-3 text-sm"
          />
          <div className="mt-4 flex justify-end gap-2">
            <Button variant="ghost" onClick={onClose}>
              Annuler
            </Button>
            <Button
              variant="primary"
              size="sm"
              disabled={!notes.trim()}
              isLoading={pending}
              onClick={() => onSubmit(notes)}
            >
              <CheckCircle2 className="mr-2 h-3.5 w-3.5" />
              Marquer résolu
            </Button>
          </div>
        </div>
      </div>
    </div>
  );
}