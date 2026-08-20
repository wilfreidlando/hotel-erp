<?php

declare(strict_types=1);

use App\Domain\Document\Enums\DocumentCategoryCode;
use App\Domain\Document\Enums\OwnerEntityType;
use App\Domain\Document\Models\Document;
use App\Domain\Document\Models\DocumentAccessLog;
use App\Domain\Document\Models\DocumentCategory;
use App\Domain\Document\Services\DocumentStorageService;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\User;
use App\Domain\Purchasing\Actions\Inputs\UploadSupplierInvoiceInput;
use App\Domain\Purchasing\Actions\UploadSupplierInvoiceAction;
use App\Domain\Purchasing\Models\Supplier;
use App\Domain\Purchasing\Models\SupplierInvoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('s3_documents');
});

function supplierInvoiceFixture(): array
{
    $establishment = Establishment::factory()->create();
    $user = User::factory()->create();

    // Catégorie M39 dédiée à la facture fournisseur — non anonymisable
    // par défaut (obligation comptable, M39-9 + M4-26).
    $category = DocumentCategory::factory()
        ->for($establishment, 'establishment')
        ->state([
            'code' => DocumentCategoryCode::SUPPLIER_INVOICE->value,
            'label_fr' => 'Facture fournisseur',
            'is_anonymisable' => false,
            'contains_pii' => false,
        ])
        ->create();

    $supplier = Supplier::factory()->for($establishment, 'establishment')->create();

    $invoice = SupplierInvoice::create([
        'establishment_id' => $establishment->id,
        'supplier_id' => $supplier->id,
        'po_id' => null,
        'invoice_number' => 'SUP-2026-0042',
        'invoice_date' => now()->toDateString(),
        'due_date' => now()->addDays(30)->toDateString(),
        'subtotal' => 50000,
        'tax_total' => 0,
        'total' => 50000,
        'currency' => 'XAF',
    ]);

    return [
        'establishment' => $establishment,
        'user' => $user,
        'category' => $category,
        'supplier' => $supplier,
        'invoice' => $invoice,
    ];
}

function supplierInvoiceTestFile(string $name = 'supplier-invoice.pdf'): UploadedFile
{
    $tmp = tempnam(sys_get_temp_dir(), 'sup-test-');
    file_put_contents($tmp, "%PDF-1.4\n%fake pdf body\n");

    return new UploadedFile($tmp, $name, 'application/pdf', null, true);
}

it('M33 → M39 — UploadSupplierInvoiceAction stocke la facture fournisseur dans M39', function (): void {
    $f = supplierInvoiceFixture();

    $document = app(UploadSupplierInvoiceAction::class)->execute(
        new UploadSupplierInvoiceInput(
            supplierInvoiceId: $f['invoice']->id,
            actorId: $f['user']->id,
            file: supplierInvoiceTestFile(),
        ),
    );

    expect($document)->toBeInstanceOf(Document::class);
    expect($document->category->code)->toBe(DocumentCategoryCode::SUPPLIER_INVOICE->value);
    expect($document->owner_type)->toBe(OwnerEntityType::VENDOR->value);
    expect($document->owner_id)->toBe($f['supplier']->id);
    expect($document->current_version_id)->not->toBeNull();

    // La référence métier est mise à jour.
    $f['invoice']->refresh();
    expect($f['invoice']->document_id)->toBe($document->id);
});

it('M33 → M39 — trace audit log émise (M39-11)', function (): void {
    $f = supplierInvoiceFixture();

    $document = app(UploadSupplierInvoiceAction::class)->execute(
        new UploadSupplierInvoiceInput(
            supplierInvoiceId: $f['invoice']->id,
            actorId: $f['user']->id,
            file: supplierInvoiceTestFile(),
        ),
    );

    $log = DocumentAccessLog::query()
        ->where('document_id', $document->id)
        ->where('action', DocumentAccessLog::ACTION_STORED)
        ->first();

    expect($log)->not->toBeNull();
    expect($log->actor_id)->toBe($f['user']->id);
});

it('M33 → M39 — checksum SHA-256 du fichier uploadé', function (): void {
    $f = supplierInvoiceFixture();

    $document = app(UploadSupplierInvoiceAction::class)->execute(
        new UploadSupplierInvoiceInput(
            supplierInvoiceId: $f['invoice']->id,
            actorId: $f['user']->id,
            file: supplierInvoiceTestFile(),
        ),
    );

    $version = $document->versions()->first();
    expect(strlen($version->checksum_sha256))->toBe(64);
    expect($version->mime_type)->toBe('application/pdf');
    expect($version->size_bytes)->toBeGreaterThan(0);
});

it('M33 → M39 — le document est consultable via son URL S3 (M39-1, M39-12)', function (): void {
    $f = supplierInvoiceFixture();

    $document = app(UploadSupplierInvoiceAction::class)->execute(
        new UploadSupplierInvoiceInput(
            supplierInvoiceId: $f['invoice']->id,
            actorId: $f['user']->id,
            file: supplierInvoiceTestFile(),
        ),
    );

    $url = app(DocumentStorageService::class)
        ->url($document->versions()->first());
    expect($url)->toBeString()->not->toBeEmpty();
});
