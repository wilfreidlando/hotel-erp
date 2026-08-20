"use client";

/**
 * M33 — Upload de la facture fournisseur reçue.
 *
 * Le service achat (ou le comptable) scanne la facture PDF reçue du
 * fournisseur et la dépose dans la voûte M39. Le lien vers la
 * `SupplierInvoice` métier est fait par `supplier_invoices.document_id`
 * (colonne déjà présente — cf. migration 2026_07_30_000002).
 *
 * Catégorie `supplier_invoice` (M39) — non anonymisable par défaut
 * (obligation comptable, M4-26).
 */

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { Button } from "@/presentation/primitives";
import { Modal } from "@/presentation/primitives/sheet";
import { useHasPermission } from "@/application/rbac/usePermission";
import {
  uploadSupplierInvoiceSchema,
  type UploadSupplierInvoiceFormValues,
} from "../schemas/documents.schema";
import { useUploadSupplierInvoice } from "../hooks";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { UUID } from "@hotel-erp/domain-types";

interface SupplierInvoiceUploadProps {
  open: boolean;
  onClose: () => void;
  establishmentId: UUID;
  supplierId: UUID;
  invoiceId: UUID;
  invoiceNumber: string;
  onUploaded?: (documentId: string) => void;
}

const MAX_SIZE_MB = 10;

export function SupplierInvoiceUpload({
  open,
  onClose,
  establishmentId,
  supplierId,
  invoiceId,
  invoiceNumber,
  onUploaded,
}: SupplierInvoiceUploadProps) {
  const canCreate = useHasPermission("establishment.document.create");
  const upload = useUploadSupplierInvoice();
  const fileRef = React.useRef<HTMLInputElement>(null);
  const [error, setError] = React.useState<string | null>(null);
  const [selectedFile, setSelectedFile] = React.useState<File | null>(null);

  const {
    register,
    handleSubmit,
    formState: { errors },
    setValue,
  } = useForm<UploadSupplierInvoiceFormValues>({
    resolver: zodResolver(uploadSupplierInvoiceSchema),
    defaultValues: {
      establishment_id: establishmentId,
      owner_type: "vendor",
      owner_id: supplierId,
      title: `Facture ${invoiceNumber}`,
    },
  });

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
        supplier_id: values.owner_id,
        invoice_id: invoiceId,
        file: values.file,
      });
      onUploaded?.(doc.id);
      onClose();
    } catch (err) {
      setError(friendlyApiMessage(err, "le dépôt de la facture fournisseur"));
    }
  });

  return (
    <Modal title={`Facture fournisseur ${invoiceNumber}`} onClose={onClose}>
      <form onSubmit={onSubmit} className="space-y-4">
        <div className="rounded-md bg-canvas-subtle border border-ink-200 p-3 text-xs">
          La facture scannée sera conservée de façon sécurisée, liée à
          la facture métier <strong>#{invoiceNumber}</strong>. Sa
          consultation est <strong>traçée</strong> (obligation comptable).
        </div>

        <div>
          <label
            htmlFor="file"
            className="block text-sm font-medium text-ink-900"
          >
            Fichier PDF (max {MAX_SIZE_MB} Mo)
          </label>
          <input
            id="file"
            ref={fileRef}
            type="file"
            accept="application/pdf"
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