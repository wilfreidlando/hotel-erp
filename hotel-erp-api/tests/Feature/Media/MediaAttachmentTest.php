<?php

declare(strict_types=1);

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\User;
use App\Domain\Media\Models\MediaAttachment;
use App\Domain\Media\Services\MediaAttachmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('s3_documents');
});

function mediaFixture(): array
{
    $est = Establishment::factory()->create();
    $user = User::factory()->create();
    DB::table('user_establishment')->insert([
        'user_id' => $user->id,
        'establishment_id' => $est->id,
        'role' => 'director',
        'active' => true,
        'joined_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return ['establishment' => $est, 'user' => $user];
}

function mediaTestFile(string $name = 'photo.jpg', int $sizeKb = 5): UploadedFile
{
    $tmp = tempnam(sys_get_temp_dir(), 'media-test-');
    // Magic bytes JPEG + padding
    $contents = "\xFF\xD8\xFF\xE0".str_repeat('X', max(1, $sizeKb * 1024 - 4));
    file_put_contents($tmp, $contents);

    return new UploadedFile($tmp, $name, 'image/jpeg', null, true);
}

it('Phase 1 — dépose un média et écrit sur S3 avec checksum', function (): void {
    $f = mediaFixture();

    $media = app(MediaAttachmentService::class)->attach(
        subjectType: 'App\\Domain\\Room\\Models\\Room',
        subjectId: (string) Str::uuid(),
        kind: 'photo',
        file: mediaTestFile(),
        actorId: $f['user']->id,
        caption: 'Photo test',
        isPrimary: true,
        metadata: ['source' => 'unit-test'],
    );

    expect($media)->toBeInstanceOf(MediaAttachment::class);
    expect(strlen($media->checksum_sha256))->toBe(64);
    expect($media->is_primary)->toBeTrue();
    expect($media->caption)->toBe('Photo test');
    expect($media->metadata)->toBe(['source' => 'unit-test']);
    expect($media->mime_type)->toBe('image/jpeg');
    expect($media->size_bytes)->toBeGreaterThan(0);

    // Le blob est sur S3 (fake) avec les bonnes métadonnées.
    Storage::disk('s3_documents')->assertExists($media->storage_key);
});

it('Phase 1 — le subject_type est validé (class_exists)', function (): void {
    $f = mediaFixture();

    expect(fn () => app(MediaAttachmentService::class)->attach(
        subjectType: 'NoSuchClass',
        subjectId: (string) Str::uuid(),
        kind: 'photo',
        file: mediaTestFile(),
        actorId: $f['user']->id,
    ))->toThrow(RuntimeException::class, "n'est pas une classe valide");
});

it('Phase 1 — le kind est obligatoire', function (): void {
    $f = mediaFixture();

    expect(fn () => app(MediaAttachmentService::class)->attach(
        subjectType: 'App\\Domain\\Room\\Models\\Room',
        subjectId: (string) Str::uuid(),
        kind: '',
        file: mediaTestFile(),
        actorId: $f['user']->id,
    ))->toThrow(RuntimeException::class, 'kind');
});

it('Phase 1 — is_primary désactive les autres primary pour le même triplet', function (): void {
    $f = mediaFixture();
    $svc = app(MediaAttachmentService::class);
    $subjectId = (string) Str::uuid();

    $first = $svc->attach(
        subjectType: 'App\\Domain\\Room\\Models\\Room',
        subjectId: $subjectId,
        kind: 'photo',
        file: mediaTestFile('a.jpg'),
        actorId: $f['user']->id,
        isPrimary: true,
    );
    $second = $svc->attach(
        subjectType: 'App\\Domain\\Room\\Models\\Room',
        subjectId: $subjectId,
        kind: 'photo',
        file: mediaTestFile('b.jpg'),
        actorId: $f['user']->id,
        isPrimary: true,
    );

    expect($first->fresh()->is_primary)->toBeFalse();
    expect($second->is_primary)->toBeTrue();
});

it('Phase 1 — forSubject filtre par subject et kind', function (): void {
    $f = mediaFixture();
    $svc = app(MediaAttachmentService::class);
    $subjectId = (string) Str::uuid();

    $svc->attach('App\\Domain\\Room\\Models\\Room', $subjectId, 'photo', mediaTestFile('a.jpg'), $f['user']->id);
    $svc->attach('App\\Domain\\Room\\Models\\Room', $subjectId, 'photo', mediaTestFile('b.jpg'), $f['user']->id);
    $svc->attach('App\\Domain\\Room\\Models\\Room', $subjectId, 'plan', mediaTestFile('c.jpg'), $f['user']->id);

    $photos = $svc->forSubject('App\\Domain\\Room\\Models\\Room', $subjectId, 'photo');
    $plans = $svc->forSubject('App\\Domain\\Room\\Models\\Room', $subjectId, 'plan');

    expect($photos)->toHaveCount(2);
    expect($plans)->toHaveCount(1);
});

it('Phase 1 — delete est un soft delete (la ligne reste, deleted_at posé)', function (): void {
    $f = mediaFixture();
    $svc = app(MediaAttachmentService::class);
    $media = $svc->attach(
        subjectType: 'App\\Domain\\Room\\Models\\Room',
        subjectId: (string) Str::uuid(),
        kind: 'photo',
        file: mediaTestFile(),
        actorId: $f['user']->id,
    );

    $svc->delete($media->id, $f['user']->id);

    // La ligne existe toujours en base, mais marquée deleted_at.
    $reloaded = MediaAttachment::query()->findOrFail($media->id);
    expect($reloaded->isDeleted())->toBeTrue();
    expect($reloaded->deleted_by)->toBe($f['user']->id);

    // forSubject l'exclut par défaut.
    $items = $svc->forSubject(
        'App\\Domain\\Room\\Models\\Room',
        $media->subject_id,
        'photo',
    );
    expect($items)->toHaveCount(0);

    // Mais apparaît si include_dead=true.
    $itemsWithDead = $svc->forSubject(
        'App\\Domain\\Room\\Models\\Room',
        $media->subject_id,
        'photo',
        includeDead: true,
    );
    expect($itemsWithDead)->toHaveCount(1);
});

it('Phase 1 — anonymise remplace le blob par un sentinel et trace qui a fait quoi', function (): void {
    $f = mediaFixture();
    $svc = app(MediaAttachmentService::class);
    $media = $svc->attach(
        subjectType: 'App\\Domain\\Room\\Models\\Room',
        subjectId: (string) Str::uuid(),
        kind: 'photo',
        file: mediaTestFile(),
        actorId: $f['user']->id,
    );

    $svc->anonymise($media->id, $f['user']->id);

    $media->refresh();
    expect($media->isAnonymised())->toBeTrue();
    expect($media->anonymised_by)->toBe($f['user']->id);
    expect($media->mime_type)->toBe('text/plain');
    expect($media->width)->toBeNull();
    expect($media->height)->toBeNull();
    expect(strlen($media->checksum_sha256))->toBe(64);
});

it('Phase 1 — reorder réordonne les display_order selon l\'ordre fourni', function (): void {
    $f = mediaFixture();
    $svc = app(MediaAttachmentService::class);
    $subjectId = (string) Str::uuid();
    $m1 = $svc->attach('App\\Domain\\Room\\Models\\Room', $subjectId, 'photo', mediaTestFile('a.jpg'), $f['user']->id);
    $m2 = $svc->attach('App\\Domain\\Room\\Models\\Room', $subjectId, 'photo', mediaTestFile('b.jpg'), $f['user']->id);
    $m3 = $svc->attach('App\\Domain\\Room\\Models\\Room', $subjectId, 'photo', mediaTestFile('c.jpg'), $f['user']->id);

    // Inverse l'ordre
    $svc->reorder('App\\Domain\\Room\\Models\\Room', $subjectId, 'photo', [$m3->id, $m2->id, $m1->id], $f['user']->id);

    $items = $svc->forSubject('App\\Domain\\Room\\Models\\Room', $subjectId, 'photo');
    expect($items->pluck('id')->all())->toBe([$m3->id, $m2->id, $m1->id]);
    expect($items[0]->display_order)->toBe(0);
    expect($items[1]->display_order)->toBe(1);
    expect($items[2]->display_order)->toBe(2);
});

it('Phase 1 — rattachement à un autre subject_type (polymorphisme)', function (): void {
    $f = mediaFixture();
    $svc = app(MediaAttachmentService::class);

    $roomId = (string) Str::uuid();
    $catId = (string) Str::uuid();

    $room = $svc->attach(
        subjectType: 'App\\Domain\\Room\\Models\\Room',
        subjectId: $roomId,
        kind: 'photo',
        file: mediaTestFile('room.jpg'),
        actorId: $f['user']->id,
    );
    $cat = $svc->attach(
        subjectType: 'App\\Domain\\RoomCategory\\Models\\RoomCategory',
        subjectId: $catId,
        kind: 'photo',
        file: mediaTestFile('cat.jpg'),
        actorId: $f['user']->id,
    );

    expect($room->subject_type)->toBe('App\\Domain\\Room\\Models\\Room');
    expect($cat->subject_type)->toBe('App\\Domain\\RoomCategory\\Models\\RoomCategory');

    // Les storage_keys sont distincts (préfixe FQCN sluggé).
    expect($room->storage_key)->not->toBe($cat->storage_key);
    expect(str_contains($room->storage_key, 'App-Domain-Room-Models-Room'))->toBeTrue();
    expect(str_contains($cat->storage_key, 'App-Domain-RoomCategory'))->toBeTrue();
});

it('Phase 1 — RLS isole les médias entre établissements', function (): void {
    $f1 = mediaFixture();
    $f2 = mediaFixture(); // second établissement

    $svc = app(MediaAttachmentService::class);

    $media1 = $svc->attach(
        subjectType: 'App\\Domain\\Room\\Models\\Room',
        subjectId: (string) Str::uuid(),
        kind: 'photo',
        file: mediaTestFile(),
        actorId: $f1['user']->id,
    );

    // Bascule RLS sur l'établissement 2
    DB::statement("SET app.current_establishment_id = '{$f2['establishment']->id}'");
    DB::statement("SET app.bypass_rls = 'false'");

    $notFound = MediaAttachment::query()->find($media1->id);
    expect($notFound)->toBeNull();

    // Remet en bypass pour les tests suivants
    DB::statement("SET app.bypass_rls = 'true'");
});
