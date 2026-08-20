"use client";

/**
 * M14 — Consultation d'une pièce d'identité (action sensible).
 *
 * Le bouton "Consulter" exige la permission
 * `establishment.document.view-sensitive` (marquée `isSensitive = true`
 * dans le catalogue). Le motif est **obligatoire** (M39-11) et est
 * persisté dans `document_access_logs`.
 *
 * Le composant retourne l'URL S3 stable fournie par l'API (ADR-0051
 * §3.4 : pas d'URL signée, pas d'expiration ; le contrôle d'accès
 * est exercé à l'API). L'URL est ouverte dans un nouvel onglet via
 * `window.open(..., '_blank')` — le `<a download>` ne fonctionne pas
 * car l'auth vit dans `localStorage`, pas en cookie (ADR-0034).
 */

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { Button } from "@/presentation/primitives";
import { Modal } from "@/presentation/primitives/sheet";
import { useHasPermission } from "@/application/rbac/usePermission";
import {
  viewIdentityDocumentSchema,
  type ViewIdentityDocumentFormValues,
} from "../schemas/documents.schema";
import { useViewIdentityDocument } from "../hooks";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { UUID } from "@hotel-erp/domain-types";

interface IdentityDocumentViewerProps {
  open: boolean;
  onClose: () => void;
  documentId: UUID;
  versionId?: UUID;
  /** Libellé humain ("CNI M. Dupont", "Passeport #1234", etc.). */
  label?: string;
  /** Mode : "view" ouvre dans un onglet, "download" force le download. */
  defaultAction?: "view" | "download";
}

const SUGGESTED_REASONS = [
  "Vérification d'identité au check-in",
  "Vérification d'identité au check-out",
  "Demande expresse du client",
  "Contrôle de police / gendarmerie",
  "Audit interne",
];

export function IdentityDocumentViewer({
  open,
  onClose,
  documentId,
  versionId,
  label = "Pièce d'identité",
  defaultAction = "view",
}: IdentityDocumentViewerProps) {
  const canViewSensitive = useHasPermission("establishment.document.view-sensitive");
  const view = useViewIdentityDocument();
  const [error, setError] = React.useState<string | null>(null);

  const {
    register,
    handleSubmit,
    formState: { errors },
    setValue,
    watch,
  } = useForm<ViewIdentityDocumentFormValues>({
    resolver: zodResolver(viewIdentityDocumentSchema),
    defaultValues: {
      document_id: documentId,
      version_id: versionId,
      action: defaultAction,
      reason: "",
    },
  });

  if (!canViewSensitive) {
    return null;
  }

  const onSubmit = handleSubmit(async (values) => {
    setError(null);
    try {
      const result = await view.mutateAsync(values);
      // Ouvre l'URL dans un nouvel onglet — `<a target="_blank">` ne
      // peut pas porter l'Authorization Bearer. Le serveur a déjà
      // exercé le contrôle d'accès (RBAC + RLS).
      window.open(result.url, "_blank", "noopener,noreferrer");
      onClose();
    } catch (err) {
      setError(friendlyApiMessage(err, "la consultation de la pièce"));
    }
  });

  const reasonValue = watch("reason");

  return (
    <Modal title={`Consulter : ${label}`} onClose={onClose}>
      <form onSubmit={onSubmit} className="space-y-4">
        <div className="rounded-md bg-ruby-50 border border-ruby-300 p-3 text-xs text-ruby-900">
          <strong>Action sensible.</strong> Cette consultation sera
          journalisée (qui, quand, pourquoi) — M39-11. Saisissez un
          motif métier explicite.
        </div>

        <div>
          <label
            htmlFor="reason"
            className="block text-sm font-medium text-ink-900"
          >
            Motif de consultation <span className="text-ruby-700">*</span>
          </label>
          <textarea
            id="reason"
            rows={3}
            minLength={3}
            maxLength={500}
            className="mt-1 block w-full rounded-md border border-ink-300 px-3 py-2 text-sm focus:border-gold-500 focus:outline-none"
            placeholder="Ex : Vérification d'identité au check-in"
            {...register("reason")}
          />
          {errors.reason && (
            <p className="mt-1 text-xs text-ruby-700">
              {errors.reason.message}
            </p>
          )}
          <p className="mt-1 text-xs text-ink-500">
            {reasonValue?.length ?? 0}/500 caractères
          </p>
        </div>

        <div>
          <label className="block text-sm font-medium text-ink-900">
            Suggestions
          </label>
          <div className="mt-1 flex flex-wrap gap-1">
            {SUGGESTED_REASONS.map((r) => (
              <button
                key={r}
                type="button"
                onClick={() => setValue("reason", r, { shouldValidate: true })}
                className="text-xs px-2 py-1 rounded border border-ink-300 hover:bg-ink-50"
              >
                {r}
              </button>
            ))}
          </div>
        </div>

        <div>
          <label
            htmlFor="action"
            className="block text-sm font-medium text-ink-900"
          >
            Action
          </label>
          <select
            id="action"
            className="mt-1 block w-full rounded-md border border-ink-300 px-3 py-2 text-sm"
            {...register("action")}
          >
            <option value="view">Consulter (ouvre dans un onglet)</option>
            <option value="download">Télécharger (ouvre l'URL)</option>
          </select>
        </div>

        {error && (
          <div className="rounded-md bg-ruby-50 border border-ruby-300 p-3 text-sm text-ruby-900">
            {error}
          </div>
        )}

        <div className="flex justify-end gap-2">
          <Button type="button" variant="ghost" onClick={onClose}>
            Annuler
          </Button>
          <Button
            type="submit"
            variant="primary"
            disabled={view.isPending || !reasonValue || reasonValue.length < 3}
          >
            {view.isPending ? "Consultation…" : "Consulter"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}