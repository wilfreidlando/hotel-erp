<?php

declare(strict_types=1);

use App\Domain\Document\Actions\RetrieveDocumentActionType;
use App\Domain\Document\Actions\UploadIdentityDocumentAction;
use App\Domain\Document\Actions\UploadIdentityDocumentInput;
use App\Domain\Document\Actions\ViewIdentityDocumentAction;
use App\Domain\Document\Actions\ViewIdentityDocumentInput;
use App\Domain\Document\Enums\DocumentCategoryCode;
use App\Domain\Document\Enums\OwnerEntityType;
use App\Domain\Document\Models\Document;
use App\Domain\Document\Models\DocumentAccessLog;
use App\Domain\Document\Models\DocumentCategory;
use App\Domain\Document\Models\DocumentVersion;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('s3_documents');
});

function idTestFixture(): array
{
    $establishment = Establishment::factory()->create();
    $user = User::factory()->create();
    $category = DocumentCategory::factory()
        ->for($establishment, 'establishment')
        ->state(['code' => DocumentCategoryCode::IDENTITY_DOCUMENT->value])
        ->create();

    return [
        'establishment' => $establishment,
        'user' => $user,
        'category' => $category,
    ];
}

function idTestFile(): UploadedFile
{
    $tmp = tempnam(sys_get_temp_dir(), 'id-test-');
    file_put_contents($tmp, str_repeat('A', 8 * 1024));

    return new UploadedFile($tmp, 'passport.jpg', 'image/jpeg', null, true);
}

it('Lot 3 — UploadIdentityDocumentAction dépose une pièce d\'identité chiffrée (M39-12)', function (): void {
    $f = idTestFixture();

    $document = app(UploadIdentityDocumentAction::class)->execute(
        new UploadIdentityDocumentInput(
            establishmentId: $f['establishment']->id,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Str::uuid(),
            title: 'Passeport M. Dupont',
            file: idTestFile(),
            actorId: $f['user']->id,
        ),
    );

    expect($document)->toBeInstanceOf(Document::class);

    /** @var DocumentVersion $version */
    $version = $document->versions()->first();
    expect($version->is_encrypted)->toBeTrue();
    expect($version->is_anonymised)->toBeFalse();

    // Trace 'stored' produite par StoreDocumentAction.
    $log = DocumentAccessLog::query()
        ->where('document_id', $document->id)
        ->where('action', DocumentAccessLog::ACTION_STORED)
        ->first();
    expect($log)->not->toBeNull();
});

it('Lot 3 — ViewIdentityDocumentAction consulte et journalise la consultation (M39-11)', function (): void {
    $f = idTestFixture();

    $document = app(UploadIdentityDocumentAction::class)->execute(
        new UploadIdentityDocumentInput(
            establishmentId: $f['establishment']->id,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Str::uuid(),
            title: 'CNI M. Dupont',
            file: idTestFile(),
            actorId: $f['user']->id,
        ),
    );

    $result = app(ViewIdentityDocumentAction::class)->execute(
        new ViewIdentityDocumentInput(
            documentId: $document->id,
            versionId: $document->current_version_id,
            actorId: $f['user']->id,
            reason: 'Vérification d\'identité au check-in',
            action: RetrieveDocumentActionType::VIEW,
        ),
    );

    expect($result->url)->toBeString()->not->toBeEmpty();

    $log = DocumentAccessLog::query()
        ->where('document_id', $document->id)
        ->where('action', DocumentAccessLog::ACTION_VIEWED)
        ->first();
    expect($log)->not->toBeNull();
    expect($log->reason)->toBe('Vérification d\'identité au check-in');
});

it('Lot 3 — motif trop court lève une exception (M39-11)', function (): void {
    $f = idTestFixture();
    $document = app(UploadIdentityDocumentAction::class)->execute(
        new UploadIdentityDocumentInput(
            establishmentId: $f['establishment']->id,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Str::uuid(),
            title: 'CNI',
            file: idTestFile(),
            actorId: $f['user']->id,
        ),
    );

    expect(fn () => app(ViewIdentityDocumentAction::class)->execute(
        new ViewIdentityDocumentInput(
            documentId: $document->id,
            versionId: $document->current_version_id,
            actorId: $f['user']->id,
            reason: 'ab', // 2 chars < 3
        ),
    ))->toThrow(RuntimeException::class);
});

it('Lot 3 — téléchargement (DOWNLOAD) journalise l\'action download', function (): void {
    $f = idTestFixture();
    $document = app(UploadIdentityDocumentAction::class)->execute(
        new UploadIdentityDocumentInput(
            establishmentId: $f['establishment']->id,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Str::uuid(),
            title: 'CNI M. Dupont',
            file: idTestFile(),
            actorId: $f['user']->id,
        ),
    );

    app(ViewIdentityDocumentAction::class)->execute(
        new ViewIdentityDocumentInput(
            documentId: $document->id,
            versionId: $document->current_version_id,
            actorId: $f['user']->id,
            reason: 'Export identité pour dossier RH',
            action: RetrieveDocumentActionType::DOWNLOAD,
        ),
    );

    $log = DocumentAccessLog::query()
        ->where('document_id', $document->id)
        ->where('action', DocumentAccessLog::ACTION_DOWNLOADED)
        ->first();
    expect($log)->not->toBeNull();
    expect($log->reason)->toBe('Export identité pour dossier RH');
});
