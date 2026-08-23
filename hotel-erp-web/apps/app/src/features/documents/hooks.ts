/**
 * Module 39 — Hooks React Query pour les documents.
 *
 * Toutes les opérations passent par `HotelErpClient.documents` (cf.
 * `@hotel-erp/api-client`). Les permissions RBAC sont résolues :
 *  - côté front, par `useHasPermission` au point d'entrée de l'écran
 *    (les hooks sont librement appelables, c'est l'UI qui gate) ;
 *  - côté back, par le middleware `require.permission` sur chaque route
 *    (cf. ADR-0032). Le front ne peut pas escalader.
 */

"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { queryKeys } from "@hotel-erp/query";
import type {
  ApiError,
  Document,
  OwnerEntityType,
  RetrieveDocumentResponse,
  StorageQuota,
  UUID,
} from "@hotel-erp/domain-types";
import type { DocumentWithRelations } from "@hotel-erp/api-client/modules/documents";

/**
 * Chantier 6 (23 août 2026) — liste les documents d'un propriétaire.
 * `IdentityDocumentUpload`/`IdentityDocumentViewer` (Lot 3) étaient
 * écrits mais sans appelant réel nulle part dans l'écran : ce hook
 * ferme le chaînon manquant (déposer → retrouver → consulter).
 */
export function useDocumentsForOwner(ownerType: OwnerEntityType, ownerId: UUID | null | undefined) {
  const { session } = useSessionContext();
  return useQuery<DocumentWithRelations[]>({
    queryKey: queryKeys.documents.forOwner(ownerType, ownerId ?? "__none__"),
    queryFn: async () => {
      if (!ownerId) return [];
      const client = createApiClient({ session });
      return client.documents.list({ owner_type: ownerType, owner_id: ownerId });
    },
    enabled: !!session && !!ownerId,
  });
}

/**
 * Quota de stockage d'un établissement — informatif, jamais bloquant.
 * La décision porteur produit 19 août 2026 : un établissement peut
 * toujours créer un document, même si le quota est dépassé. On
 * affiche le quota comme une *information*, pas comme une *contrainte*.
 */
export function useStorageQuota(establishmentId: UUID | null | undefined) {
  const { session } = useSessionContext();
  return useQuery<StorageQuota | null>({
    queryKey: queryKeys.documents.quota(establishmentId ?? "__none__"),
    queryFn: async () => {
      if (!establishmentId) return null;
      const client = createApiClient({ session });
      return client.documents.quota(establishmentId);
    },
    enabled: !!session && !!establishmentId,
    staleTime: 60_000,
  });
}

export function useUploadIdentityDocument() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Document,
    ApiError,
    {
      establishment_id: UUID;
      owner_id: UUID;
      title: string;
      file: File;
    }
  >({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.documents.upload({
        category_code: "identity_document",
        owner_type: "guest",
        owner_id: input.owner_id,
        establishment_id: input.establishment_id,
        title: input.title,
        file: input.file,
        filename: input.file.name,
        mime_type: input.file.type,
      });
      return res;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.documents.all });
      toast.success("Pièce d'identité enregistrée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useViewIdentityDocument() {
  const { session } = useSessionContext();
  const toast = useToast();
  return useMutation<
    RetrieveDocumentResponse,
    ApiError,
    {
      document_id: UUID;
      version_id?: UUID;
      action: "view" | "download";
      reason: string;
    }
  >({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      return client.documents.view(input);
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useUploadSupplierInvoice() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Document,
    ApiError,
    {
      establishment_id: UUID;
      supplier_id: UUID;
      invoice_id: UUID;
      file: File;
    }
  >({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.documents.upload({
        category_code: "supplier_invoice",
        owner_type: "vendor",
        owner_id: input.supplier_id,
        establishment_id: input.establishment_id,
        title: `Facture fournisseur ${input.invoice_id}`,
        file: input.file,
        filename: input.file.name,
        mime_type: input.file.type,
      });
      return res;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.documents.all });
      qc.invalidateQueries({ queryKey: queryKeys.purchasing.supplierInvoices() });
      toast.success("Facture fournisseur uploadée.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}

export function useAnonymiseDocument() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  return useMutation<
    Document,
    ApiError,
    { document_id: UUID; reason: string }
  >({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.documents.anonymise(input);
      return res;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.documents.all });
      toast.success("Document anonymisé.");
    },
    onError: (err) => toast.error(friendlyApiMessage(err)),
  });
}