"use client";

/**
 * M39 — Barrel de la feature documents.
 *
 * Composants exposés (cf. apps/app/src/features/{purchasing,check-in}/hooks.ts
 * pour la convention).
 *
 *   <IdentityDocumentUpload />   — M14 : capture au front desk
 *   <IdentityDocumentViewer />   — M14 : consultation (sensible, M39-11)
 *   <SupplierInvoiceUpload />    — M33 : scan de la facture reçue
 *   <DocumentQuotaWidget />      — Quota informatif (M7)
 *
 * Permissions vérifiées via `useHasPermission` au point d'entrée
 * (cf. ADR-0032) — un utilisateur sans la permission ne voit pas
 * l'action, et l'API l'aurait rejeté de toute façon.
 */

export { IdentityDocumentUpload } from "./identity-document-upload";
export { IdentityDocumentViewer } from "./identity-document-viewer";
export { SupplierInvoiceUpload } from "./supplier-invoice-upload";
export { DocumentQuotaWidget } from "./document-quota-widget";
export { useStorageQuota } from "../hooks";