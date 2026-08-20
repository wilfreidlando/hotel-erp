<?php

declare(strict_types=1);

use App\Domain\Document\Actions\AnonymiseDocumentAction;
use App\Domain\Document\Actions\AnonymiseDocumentInput;
use App\Domain\Document\Actions\AppendDocumentVersionAction;
use App\Domain\Document\Actions\AppendDocumentVersionInput;
use App\Domain\Document\Actions\RetrieveDocumentAction;
use App\Domain\Document\Actions\RetrieveDocumentActionType;
use App\Domain\Document\Actions\RetrieveDocumentInput;
use App\Domain\Document\Actions\StoreDocumentAction;
use App\Domain\Document\Actions\StoreDocumentInput;
use App\Domain\Document\Enums\DocumentCategoryCode;
use App\Domain\Document\Enums\OwnerEntityType;
use App\Domain\Document\Events\DocumentAnonymised;
use App\Domain\Document\Events\DocumentStored;
use App\Domain\Document\Exceptions\DocumentIntegrityException;
use App\Domain\Document\Exceptions\DocumentNotAnonymisableException;
use App\Domain\Document\Models\Document;
use App\Domain\Document\Models\DocumentAccessLog;
use App\Domain\Document\Models\DocumentCategory;
use App\Domain\Document\Models\DocumentVersion;
use App\Domain\Document\Services\DocumentStorageService;
use App\Domain\Document\Services\StorageQuota;
use App\Domain\Document\Services\StorageQuotaService;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

uses(RefreshDatabase::class);

/**
 * Helper — crée un établissement + un utilisateur + une catégorie
 * documentaire. RLS bypassée par TestCase::setUp() + tenancy.disabled.
 */
function documentTestFixture(?DocumentCategoryCode $code = null): array
{
    $code ??= DocumentCategoryCode::IDENTITY_DOCUMENT;
    $establishment = Establishment::factory()->create();
    $user = User::factory()->create();
    $category = DocumentCategory::factory()
        ->for($establishment, 'establishment')
        ->state(['code' => $code->value])
        ->create();

    return [
        'establishment' => $establishment,
        'user' => $user,
        'category' => $category,
    ];
}

function documentTestFile(string $name = 'id-card.jpg', int $sizeKb = 12): UploadedFile
{
    $tmp = tempnam(sys_get_temp_dir(), 'doc-test-');
    file_put_contents($tmp, str_repeat('A', $sizeKb * 1024));

    return new UploadedFile($tmp, $name, 'image/jpeg', null, true);
}

/**
 * Le bucket `s3_documents` est résolu en mode fake (Storage::fake) en
 * test — pas de réseau, pas de dépendance externe. Le driver reste
 * nominal `s3_documents` (cf. ADR-0051 §3.1 — S3 only).
 */
beforeEach(function (): void {
    Storage::fake('s3_documents');
});

it('M39-1 — dépose un document avec checksum SHA-256 et trace document_access_log', function (): void {
    Event::fake([DocumentStored::class]);
    $f = documentTestFixture();

    $document = app(StoreDocumentAction::class)->execute(
        new StoreDocumentInput(
            establishmentId: $f['establishment']->id,
            categoryCode: DocumentCategoryCode::IDENTITY_DOCUMENT,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Str::uuid(),
            title: 'Passeport M. Dupont',
            file: documentTestFile(),
            actorId: $f['user']->id,
        ),
    );

    expect($document)->toBeInstanceOf(Document::class);
    expect($document->current_version_id)->not->toBeNull();

    /** @var DocumentVersion $version */
    $version = $document->versions()->first();
    expect(strlen($version->checksum_sha256))->toBe(64);
    expect($version->size_bytes)->toBeGreaterThan(0);
    expect($version->is_encrypted)->toBeTrue();
    // Le mime_type est calculé par PHP à partir du contenu réel. La
    // signature sha-256 est invariante et testée ; le mime dépend du
    // driver de détection utilisé par PHP.
    expect($version->mime_type)->toBeString()->not->toBeEmpty();

    // Trace access_log (M39-11)
    $log = DocumentAccessLog::query()
        ->where('document_id', $document->id)
        ->first();
    expect($log)->not->toBeNull();
    expect($log->action)->toBe(DocumentAccessLog::ACTION_STORED);

    Event::assertDispatched(DocumentStored::class);
});

it('M39-11 — consulte un document et trace la consultation', function (): void {
    $f = documentTestFixture();
    $document = app(StoreDocumentAction::class)->execute(
        new StoreDocumentInput(
            establishmentId: $f['establishment']->id,
            categoryCode: DocumentCategoryCode::IDENTITY_DOCUMENT,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Str::uuid(),
            title: 'Passeport M. Dupont',
            file: documentTestFile(),
            actorId: $f['user']->id,
        ),
    );

    $result = app(RetrieveDocumentAction::class)->execute(
        new RetrieveDocumentInput(
            documentId: $document->id,
            versionId: $document->current_version_id,
            actorId: $f['user']->id,
            action: RetrieveDocumentActionType::VIEW,
            reason: 'Vérification d\'identité au comptoir',
        ),
    );

    // L'URL est non-vide et correspond à la clé de stockage.
    expect($result->url)->toBeString()->not->toBeEmpty()
        ->and($result->document->id)->toBe($document->id);

    $log = DocumentAccessLog::query()
        ->where('document_id', $document->id)
        ->where('action', DocumentAccessLog::ACTION_VIEWED)
        ->first();
    expect($log)->not->toBeNull();
    expect($log->reason)->toBe('Vérification d\'identité au comptoir');
});

it('M39-2 — un établissement B ne peut pas consulter un document de l\'établissement A', function (): void {
    $fA = documentTestFixture();
    $documentA = app(StoreDocumentAction::class)->execute(
        new StoreDocumentInput(
            establishmentId: $fA['establishment']->id,
            categoryCode: DocumentCategoryCode::IDENTITY_DOCUMENT,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Illuminate\Support\Str::uuid(),
            title: 'Doc établissement A',
            file: documentTestFile(),
            actorId: $fA['user']->id,
        ),
    );

    $fB = documentTestFixture();

    // Bascule RLS : on retire le bypass et on fixe le contexte à B.
    DB::statement("SET app.current_establishment_id = '{$fB['establishment']->id}'");
    DB::statement("SET app.bypass_rls = 'false'");

    try {
        // B essaie de consulter le document de A — doit recevoir 404
        // (jamais 403, pour ne pas révéler l'existence du document).
        expect(fn () => app(RetrieveDocumentAction::class)->execute(
            new RetrieveDocumentInput(
                documentId: $documentA->id,
                versionId: $documentA->current_version_id,
                actorId: $fB['user']->id,
            ),
        ))->toThrow(NotFoundHttpException::class);
    } finally {
        DB::statement("SET app.bypass_rls = 'true'");
        DB::statement('RESET app.current_establishment_id');
    }
});

it('M39-10 / ADR-0054 — append une nouvelle version ne modifie jamais l\'ancienne', function (): void {
    $f = documentTestFixture();
    $document = app(StoreDocumentAction::class)->execute(
        new StoreDocumentInput(
            establishmentId: $f['establishment']->id,
            categoryCode: DocumentCategoryCode::IDENTITY_DOCUMENT,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Str::uuid(),
            title: 'Doc v1',
            file: documentTestFile('v1.jpg', 5),
            actorId: $f['user']->id,
        ),
    );

    /** @var DocumentVersion $v1 */
    $v1 = $document->versions()->where('version_number', 1)->first();
    $v1Checksum = $v1->checksum_sha256;
    $v1Key = $v1->storage_key;

    // Append v2
    $v2 = app(AppendDocumentVersionAction::class)->execute(
        new AppendDocumentVersionInput(
            documentId: $document->id,
            file: documentTestFile('v2.jpg', 7),
            actorId: $f['user']->id,
            reason: 'Re-scan meilleure qualité',
        ),
    );

    expect($v2->version_number)->toBe(2);

    // v1 doit être intacte
    $v1->refresh();
    expect($v1->checksum_sha256)->toBe($v1Checksum);
    expect($v1->storage_key)->toBe($v1Key);

    // Le document pointe vers v2
    $document->refresh();
    expect($document->current_version_id)->toBe($v2->id);
});

it('M39-9 — anonymise un document identity_document', function (): void {
    Event::fake([DocumentAnonymised::class]);
    $f = documentTestFixture(DocumentCategoryCode::IDENTITY_DOCUMENT);

    $document = app(StoreDocumentAction::class)->execute(
        new StoreDocumentInput(
            establishmentId: $f['establishment']->id,
            categoryCode: DocumentCategoryCode::IDENTITY_DOCUMENT,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Str::uuid(),
            title: 'Doc RGPD',
            file: documentTestFile(),
            actorId: $f['user']->id,
        ),
    );

    app(AnonymiseDocumentAction::class)->execute(
        new AnonymiseDocumentInput(
            documentId: $document->id,
            actorId: $f['user']->id,
            reason: 'Demande droit à l\'oubli client #42',
        ),
    );

    $document->refresh();
    expect($document->is_anonymised)->toBeTrue();
    expect($document->anonymisation_reason)->toBe('Demande droit à l\'oubli client #42');

    /** @var DocumentVersion $version */
    $sentinelVersion = $document->versions()->where('is_anonymised', true)->first();
    expect($sentinelVersion)->not->toBeNull();
    expect($sentinelVersion->mime_type)->toBe('text/plain');
    expect($document->current_version_id)->toBe($sentinelVersion->id);

    Event::assertDispatched(DocumentAnonymised::class);
});

it('M39-9 — refuse l\'anonymisation d\'une catégorie non anonymisable (facture)', function (): void {
    $f = documentTestFixture();
    // Override la catégorie pour la rendre non anonymisable. La
    // sémantique testée est : "toute catégorie marquée
    // is_anonymisable = false refuse l'anonymisation" — la catégorie
    // concrète (facture, contrat, document comptable…) importe peu,
    // c'est le flag qui décide.
    $f['category']->update(['is_anonymisable' => false]);

    $document = app(StoreDocumentAction::class)->execute(
        new StoreDocumentInput(
            establishmentId: $f['establishment']->id,
            categoryCode: DocumentCategoryCode::IDENTITY_DOCUMENT,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Illuminate\Support\Str::uuid(),
            title: 'Document test non anonymisable',
            file: documentTestFile(),
            actorId: $f['user']->id,
        ),
    );

    expect(fn () => app(AnonymiseDocumentAction::class)->execute(
        new AnonymiseDocumentInput(
            documentId: $document->id,
            actorId: $f['user']->id,
            reason: 'Test',
        ),
    ))->toThrow(DocumentNotAnonymisableException::class);
});

it('M39-9 — anonymisation idempotente : un second appel est un no-op tracé', function (): void {
    $f = documentTestFixture(DocumentCategoryCode::IDENTITY_DOCUMENT);

    $document = app(StoreDocumentAction::class)->execute(
        new StoreDocumentInput(
            establishmentId: $f['establishment']->id,
            categoryCode: DocumentCategoryCode::IDENTITY_DOCUMENT,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Str::uuid(),
            title: 'Doc RGPD',
            file: documentTestFile(),
            actorId: $f['user']->id,
        ),
    );

    app(AnonymiseDocumentAction::class)->execute(
        new AnonymiseDocumentInput(
            documentId: $document->id,
            actorId: $f['user']->id,
            reason: 'Premier passage',
        ),
    );

    // Second appel — pas d'exception, on récupère le document inchangé.
    $second = app(AnonymiseDocumentAction::class)->execute(
        new AnonymiseDocumentInput(
            documentId: $document->id,
            actorId: $f['user']->id,
            reason: 'Second passage (idempotent)',
        ),
    );

    expect($second->is_anonymised)->toBeTrue();

    // Trace = deux entrées, dont une 'anonymised_already'.
    $logs = DocumentAccessLog::query()
        ->where('document_id', $document->id)
        ->whereIn('action', [
            DocumentAccessLog::ACTION_ANONYMISED,
            DocumentAccessLog::ACTION_ANONYMISED_ALREADY,
        ])
        ->get();
    expect($logs)->toHaveCount(2);

    // Le nombre de versions est passé de 1 (initiale) à 2 (initiale + sentinel).
    expect($document->versions()->count())->toBe(2);
});

it('M39-9 — refus si le motif d\'anonymisation est vide', function (): void {
    $f = documentTestFixture(DocumentCategoryCode::IDENTITY_DOCUMENT);
    $document = app(StoreDocumentAction::class)->execute(
        new StoreDocumentInput(
            establishmentId: $f['establishment']->id,
            categoryCode: DocumentCategoryCode::IDENTITY_DOCUMENT,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Str::uuid(),
            title: 'Doc',
            file: documentTestFile(),
            actorId: $f['user']->id,
        ),
    );

    expect(fn () => app(AnonymiseDocumentAction::class)->execute(
        new AnonymiseDocumentInput(
            documentId: $document->id,
            actorId: $f['user']->id,
            reason: '   ',
        ),
    ))->toThrow(RuntimeException::class);
});

it('StorageQuotaService — agrège document_count, version_count, total_bytes par établissement', function (): void {
    $fA = documentTestFixture();
    $fB = documentTestFixture();

    // 3 docs dans A
    for ($i = 0; $i < 3; $i++) {
        app(StoreDocumentAction::class)->execute(
            new StoreDocumentInput(
                establishmentId: $fA['establishment']->id,
                categoryCode: DocumentCategoryCode::IDENTITY_DOCUMENT,
                ownerType: OwnerEntityType::GUEST,
                ownerId: (string) Str::uuid(),
                title: "Doc A #$i",
                file: documentTestFile('a'.$i.'.jpg', 8),
                actorId: $fA['user']->id,
            ),
        );
    }

    // 1 doc dans B
    app(StoreDocumentAction::class)->execute(
        new StoreDocumentInput(
            establishmentId: $fB['establishment']->id,
            categoryCode: DocumentCategoryCode::IDENTITY_DOCUMENT,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Str::uuid(),
            title: 'Doc B',
            file: documentTestFile('b.jpg', 4),
            actorId: $fB['user']->id,
        ),
    );

    $quotaA = app(StorageQuotaService::class)->for($fA['establishment']->id);
    expect($quotaA)->toBeInstanceOf(StorageQuota::class);
    expect($quotaA->documentCount)->toBe(3);
    expect($quotaA->versionCount)->toBe(3);
    expect($quotaA->totalBytes)->toBeGreaterThan(0);

    $quotaB = app(StorageQuotaService::class)->for($fB['establishment']->id);
    expect($quotaB->documentCount)->toBe(1);
});

it('ADR-0051 — checksum mismatch lève DocumentIntegrityException', function (): void {
    $f = documentTestFixture();
    $document = app(StoreDocumentAction::class)->execute(
        new StoreDocumentInput(
            establishmentId: $f['establishment']->id,
            categoryCode: DocumentCategoryCode::IDENTITY_DOCUMENT,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Str::uuid(),
            title: 'Doc',
            file: documentTestFile(),
            actorId: $f['user']->id,
        ),
    );

    /** @var DocumentVersion $version */
    $version = $document->versions()->first();

    // Altération du blob hors API
    Storage::disk('s3_documents')->put($version->storage_key, 'corrupted-content');

    // Le verifyIntegrity doit lever.
    expect(fn () => app(DocumentStorageService::class)->verifyIntegrity($version))
        ->toThrow(DocumentIntegrityException::class);
});

it('ADR-0051 §3.4 — l\'URL retournée est stable (pas de signature, pas d\'expiration)', function (): void {
    $f = documentTestFixture();
    $document = app(StoreDocumentAction::class)->execute(
        new StoreDocumentInput(
            establishmentId: $f['establishment']->id,
            categoryCode: DocumentCategoryCode::IDENTITY_DOCUMENT,
            ownerType: OwnerEntityType::GUEST,
            ownerId: (string) Str::uuid(),
            title: 'Doc',
            file: documentTestFile(),
            actorId: $f['user']->id,
        ),
    );

    /** @var DocumentVersion $version */
    $version = $document->versions()->first();
    $storage = app(DocumentStorageService::class);

    $url1 = $storage->url($version);
    $url2 = $storage->url($version);
    expect($url1)->toBe($url2);

    // Aucune query string de signature AWS v4
    expect($url1)->not->toContain('X-Amz-Signature')
        ->and($url1)->not->toContain('X-Amz-Expires');
});

it('ADR-0055 — les colonnes pii_payload_encrypted utilisent le cast encrypted', function (): void {
    $version = new DocumentVersion;
    $casts = $version->getCasts();
    expect($casts)->toHaveKey('pii_payload_encrypted');
    expect($casts['pii_payload_encrypted'])->toStartWith('encrypted');
});
