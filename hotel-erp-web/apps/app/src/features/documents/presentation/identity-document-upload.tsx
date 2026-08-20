"use client";

/**
 * M14 — Capture d'une pièce d'identité (front desk / back-office).
 *
 * Modal qui présente un input file, valide le format (JPEG/PNG/PDF,
 * max 10 Mo) côté client, et appelle `useUploadIdentityDocument`.
 *
 * Permissions : `useHasPermission("establishment.document.create")`
 * gate le bouton ; la permission sensible `view-sensitive` est
 * réservée à la consultation, pas à l'upload.
 *
 * Pas de capture caméra (getUserMedia) pour l'instant — l'input
 * file standard est utilisé (tablette = "fichier depuis Files" / "photo
 * depuis Pellicule"). Le scan caméra sera ajouté dans un lot ultérieur
 * via l'API `capture` + `<input type="file" accept="image/*"
 * capture="environment">` — déjà supporté par tous les navigateurs
 * modernes.
 */

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { Button } from "@/presentation/primitives";
import { Modal } from "@/presentation/primitives/sheet";
import { useHasPermission } from "@/application/rbac/usePermission";
import {
  uploadIdentityDocumentSchema,
  type UploadIdentityDocumentFormValues,
} from "../schemas/documents.schema";
import { useUploadIdentityDocument } from "../hooks";
import { friendlyApiMessage } from "@/presentation/use-api-error";

interface IdentityDocumentUploadProps {
  open: boolean;
  onClose: () => void;
  establishmentId: string;
  /** Type d'owner — par défaut "guest" (pièce d'identité d'un client hébergé). */
  ownerType?: "guest" | "stay";
  /** ID du guest ou du stay. */
  ownerId: string;
  /** Titre par défaut, modifiable. */
  defaultTitle?: string;
  /** Callback après succès. */
  onUploaded?: (documentId: string) => void;
}

const MAX_SIZE_MB = 10;

export function IdentityDocumentUpload({
  open,
  onClose,
  establishmentId,
  ownerType = "guest",
  ownerId,
  defaultTitle = "Pièce d'identité",
  onUploaded,
}: IdentityDocumentUploadProps) {
  const canCreate = useHasPermission("establishment.document.create");
  const canViewSensitive = useHasPermission("establishment.document.view-sensitive");
  const upload = useUploadIdentityDocument();
  const fileRef = React.useRef<HTMLInputElement>(null);
  const [error, setError] = React.useState<string | null>(null);
  const [selectedFile, setSelectedFile] = React.useState<File | null>(null);

  const {
    register,
    handleSubmit,
    formState: { errors },
    setValue,
    watch,
  } = useForm<UploadIdentityDocumentFormValues>({
    resolver: zodResolver(uploadIdentityDocumentSchema),
    defaultValues: {
      establishment_id: establishmentId,
      owner_type: ownerType,
      owner_id: ownerId,
      title: defaultTitle,
    },
  });

  // Si l'utilisateur n'a pas la permission de créer un document, le
  // composant est purement défensif : pas de bouton, pas de render.
  if (!canCreate) {
    return null;
  }

  const onFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0] ?? null;
    setSelectedFile(file);
    setValue("file", file as unknown as File, { shouldValidate: true });
    setError(null);
  };

  const onSubmit = handleSubmit(async (values) => {
    setError(null);
    try {
      const doc = await upload.mutateAsync({
        establishment_id: values.establishment_id,
        owner_id: values.owner_id,
        title: values.title,
        file: values.file,
      });
      onUploaded?.(doc.id);
      onClose();
    } catch (err) {
      setError(friendlyApiMessage(err, "l'ajout de la pièce d'identité"));
    }
  });

  const titleValue = watch("title");

  return (
    <Modal title="Pièce d'identité" onClose={onClose}>
      <form onSubmit={onSubmit} className="space-y-4">
        <div>
          <label className="block text-sm font-medium text-ink-900">
            Type d'entité
          </label>
          <div className="mt-1 text-sm text-ink-700">
            {ownerType === "guest" ? "Client hébergé" : "Séjour"}
          </div>
        </div>

        <div>
          <label
            htmlFor="title"
            className="block text-sm font-medium text-ink-900"
          >
            Titre
          </label>
          <input
            id="title"
            type="text"
            maxLength={255}
            className="mt-1 block w-full rounded-md border border-ink-300 px-3 py-2 text-sm focus:border-gold-500 focus:outline-none"
            {...register("title")}
          />
          {errors.title && (
            <p className="mt-1 text-xs text-ruby-700">{errors.title.message}</p>
          )}
        </div>

        <div>
          <label
            htmlFor="file"
            className="block text-sm font-medium text-ink-900"
          >
            Fichier (JPEG, PNG, WebP, PDF — max {MAX_SIZE_MB} Mo)
          </label>
          <input
            id="file"
            ref={fileRef}
            type="file"
            accept="image/jpeg,image/png,image/webp,application/pdf"
            onChange={onFileChange}
            className="mt-1 block w-full text-sm"
          />
          {selectedFile && (
            <p className="mt-1 text-xs text-ink-600">
              {selectedFile.name} —{" "}
              {(selectedFile.size / 1024).toFixed(0)} Ko
            </p>
          )}
          {errors.file && (
            <p className="mt-1 text-xs text-ruby-700">
              {errors.file.message as string}
            </p>
          )}
        </div>

        {canViewSensitive && (
          <div className="rounded-md bg-amber-50 border border-amber-300 p-3 text-xs text-amber-900">
            Cette pièce est marquée <strong>sensible (PII)</strong>. Sa
            consultation par un rôle autorisé sera journalisée (M39-11)
            avec le motif fourni.
          </div>
        )}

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
            disabled={upload.isPending || !selectedFile}
          >
            {upload.isPending ? "Envoi…" : "Enregistrer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}