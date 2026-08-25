"use client";

/**
 * Phase 1 — MediaUploader : dépose un média via multipart.
 *
 * Composant polymorphe : utilisé par toute page qui doit attacher une
 * image à un subject. Le bouton "Ajouter une photo" est centré sur
 * l'action, aucune logique métier dans le composant lui-même.
 *
 * Permissions : aucune permission dédiée côté serveur. Le média est
 * une sous-ressource de l'entité parente — l'opérateur qui peut
 * muter l'entité peut muter ses médias. Le composant s'affiche
 * pour toute personne authentifiée dans le périmètre établissement.
 *
 * Validation : la Zod schema côté client + la validation applicative
 * côté serveur (Eloquent `booted` + FormRequest). Pas de validation
 * mét métier ici — c'est le rôle du backend.
 */

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { ImagePlus, Upload } from "lucide-react";
import {
  Button,
  Modal,
  Input,
  Spinner
} from "@/presentation/primitives";
import { useUploadMedia } from "../hooks";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import {
  uploadMediaSchema,
  type UploadMediaFormValues,
} from "../schemas/media.schema";

interface MediaUploaderProps {
  open: boolean;
  onClose: () => void;
  subjectType: string;
  subjectId: string;
  kind: string;
  /** Titre par défaut affiché dans le modal. */
  defaultCaption?: string;
  /** Suggestion de media principal (radio). */
  allowPrimary?: boolean;
  /** Callback après succès. */
  onUploaded?: (media: { id: string; url: string | null }) => void;
}

export function MediaUploader({
  open,
  onClose,
  subjectType,
  subjectId,
  kind,
  defaultCaption = "",
  allowPrimary = true,
  onUploaded,
}: MediaUploaderProps) {
  // Le média est une sous-ressource de l'entité parente — pas de
  // permission dédiée côté front. Le composant est rendu pour toute
  // personne authentifiée dans le périmètre établissement.
  const upload = useUploadMedia();
  const fileRef = React.useRef<HTMLInputElement>(null);
  const [error, setError] = React.useState<string | null>(null);

  const {
    register,
    handleSubmit,
    formState: { errors },
    setValue,
    watch,
    reset,
  } = useForm<UploadMediaFormValues>({
    resolver: zodResolver(uploadMediaSchema),
    defaultValues: {
      subject_type: subjectType,
      subject_id: subjectId,
      kind,
      caption: defaultCaption,
      is_primary: false,
    },
  });

  React.useEffect(() => {
    if (open) {
      reset({
        subject_type: subjectType,
        subject_id: subjectId,
        kind,
        caption: defaultCaption,
        is_primary: false,
      });
      setError(null);
    }
  }, [open, subjectType, subjectId, kind, defaultCaption, reset]);

  const onFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0] ?? null;
    setValue("file", file as unknown as File, { shouldValidate: true });
    setError(null);
  };

  const onSubmit = handleSubmit(async (values) => {
    setError(null);
    try {
      const media = await upload.mutateAsync(values);
      onUploaded?.({ id: media.id, url: media.url });
      onClose();
    } catch (err) {
      setError(friendlyApiMessage(err, "l'ajout du média"));
    }
  });

  const fileValue = watch("file");
  const captionValue = watch("caption");

  return (
    <Modal title="Ajouter un média" onClose={onClose}>
      <form onSubmit={onSubmit} className="space-y-4">
        <div>
          <label className="block text-sm font-medium text-ink-900">
            Type
          </label>
          <div className="mt-1 text-sm text-ink-700">
            <code className="rounded bg-canvas-subtle px-1.5 py-0.5 text-xs">
              {subjectType.split("\\").pop()}
            </code>
            <span className="ml-2 text-xs text-ink-500">kind={kind}</span>
          </div>
        </div>

        <div>
          <label htmlFor="file" className="block text-sm font-medium text-ink-900">
            Fichier (JPEG, PNG, WebP, PDF — max 50 Mo)
          </label>
          <input
            id="file"
            ref={fileRef}
            type="file"
            accept="image/jpeg,image/png,image/webp,application/pdf"
            onChange={onFileChange}
            className="mt-1 block w-full text-sm"
          />
          {fileValue && (
            <p className="mt-1 text-xs text-ink-600">
              {(fileValue as File).name} —{" "}
              {(((fileValue as File).size / 1024) | 0)} Ko
            </p>
          )}
          {errors.file && (
            <p className="mt-1 text-xs text-ruby-700">
              {errors.file.message as string}
            </p>
          )}
        </div>

        <div>
          <label htmlFor="caption" className="block text-sm font-medium text-ink-900">
            Légende (optionnel)
          </label>
          <Input
            id="caption"
            {...register("caption")}
            placeholder="Ex : Vue côté jardin"
            maxLength={500}
          />
          {errors.caption && (
            <p className="mt-1 text-xs text-ruby-700">{errors.caption.message}</p>
          )}
        </div>

        {allowPrimary && (
          <div>
            <label className="flex items-center gap-2 text-sm">
              <input
                type="checkbox"
                {...register("is_primary")}
                className="h-4 w-4 rounded border-ink-300"
              />
              <span>Définir comme média <strong>principal</strong> de ce {kind}</span>
            </label>
            <p className="mt-1 ml-6 text-xs text-ink-500">
              L&apos;ancien média principal (s&apos;il existe) sera désactivé.
            </p>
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
            disabled={upload.isPending || !fileValue}
            leftIcon={
              upload.isPending ? (
                <Spinner size={14} className="shrink-0" />
              ) : (
                <Upload className="h-4 w-4" />
              )
            }
          >
            {upload.isPending ? "Upload en cours…" : "Déposer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}