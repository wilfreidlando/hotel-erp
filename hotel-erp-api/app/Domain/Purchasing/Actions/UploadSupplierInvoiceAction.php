<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Document\Actions\StoreDocumentAction;
use App\Domain\Document\Actions\StoreDocumentInput;
use App\Domain\Document\Enums\DocumentCategoryCode;
use App\Domain\Document\Enums\OwnerEntityType;
use App\Domain\Document\Models\Document;
use App\Domain\Purchasing\Actions\Inputs\UploadSupplierInvoiceInput;
use App\Domain\Purchasing\Models\SupplierInvoice;
use App\Domain\Support\BaseAction;

/**
 * M33 → M39 — Upload de la **facture fournisseur reçue** comme
 * document importé.
 *
 * C'est l'un des premiers consommateurs réels de M39 : la facture
 * fournisseur est un **document scanné/uploadé par l'utilisateur**
 * (le service achat), pas un rendu de données structurées. Elle
 * doit donc être stockée dans la voûte M39 (S3, RLS, journal,
 * intégrité), avec :
 *  - `category_code` = `supplier_invoice` (ajoutée par M33 à l'enum
 *    M39 — voir `DocumentCategoryCode`) ;
 *  - `owner_type` = `vendor` (l'entité à laquelle le document est
 *    rattaché : le fournisseur) ;
 *  - `owner_id` = `supplier_invoices.supplier_id` (lien vers le
 *    fournisseur).
 *
 * Le `supplier_invoices.document_id` (colonne déjà présente en base)
 * est mis à jour avec l'ID du document créé — c'est le lien de
 * référence métier.
 *
 * Pas d'idempotence : un second appel créerait un second document.
 * C'est volontaire — la facture fournisseur peut être re-soumise
 * (cas de correction d'erreur), chaque version reste immuable.
 */
final class UploadSupplierInvoiceAction extends BaseAction
{
    public function __construct(
        private readonly StoreDocumentAction $store,
    ) {}

    public function execute(UploadSupplierInvoiceInput $input): Document
    {
        return $this->transaction(function () use ($input): Document {
            /** @var SupplierInvoice $invoice */
            $invoice = SupplierInvoice::query()
                ->where('id', $input->supplierInvoiceId)
                ->firstOrFail();

            $document = $this->store->execute(
                new StoreDocumentInput(
                    establishmentId: $invoice->establishment_id,
                    categoryCode: DocumentCategoryCode::SUPPLIER_INVOICE,
                    ownerType: OwnerEntityType::VENDOR,
                    ownerId: $invoice->supplier_id,
                    title: sprintf(
                        'Facture fournisseur %s — %s',
                        $invoice->invoice_number,
                        $invoice->supplier_id,
                    ),
                    file: $input->file,
                    actorId: $input->actorId,
                    terminalId: $input->terminalId,
                ),
            );

            // Mise à jour de la référence métier (colonne document_id).
            // La table supplier_invoices autorise UPDATE (seul
            // document_versions est REVOKEd, cf. ADR-0054).
            $invoice->document_id = $document->id;
            $invoice->save();

            return $document;
        });
    }
}
