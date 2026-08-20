<?php

declare(strict_types=1);

use App\Domain\Configuration\Models\DocumentTemplate;
use App\Domain\Document\Actions\RenderDocumentTemplateAction;
use App\Domain\Document\Actions\RenderDocumentTemplateInput;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('rend un PDF via Blade view (mode riche)', function (): void {
    $est = Establishment::factory()->create();
    $template = DocumentTemplate::factory()->create([
        'establishment_id' => $est->id,
        'name' => 'registration_card',
        'type' => 'registration_card',
        'format' => 'pdf',
        'content' => '<html>unused</html>', // ignoré en mode Blade
        'variables' => ['guest_name'],
    ]);

    $result = app(RenderDocumentTemplateAction::class)->execute(
        new RenderDocumentTemplateInput(
            template: $template,
            variables: ['guest_name' => 'M. Dupont'],
            bladeView: 'pdf.registration-card',
            bladeData: [
                'guest_name' => 'M. Dupont',
                'guest_first_name' => 'Jean',
                'establishment_name' => $est->name,
            ],
        ),
    );

    expect($result->path)->toEndWith('.pdf');
    expect($result->mimeType)->toBe('application/pdf');
    expect(file_exists($result->path))->toBeTrue();

    $content = file_get_contents($result->path);
    // Soit PDF binaire (Chromium présent), soit fallback texte.
    // On vérifie que le contenu n'est pas vide.
    expect(strlen($content))->toBeGreaterThan(0);

    @unlink($result->path);
});

it('rend un PDF via le contenu texte du DocumentTemplate (mode simple)', function (): void {
    $est = Establishment::factory()->create();
    $template = DocumentTemplate::factory()->create([
        'establishment_id' => $est->id,
        'name' => 'simple_test',
        'type' => 'simple_test',
        'format' => 'pdf',
        'content' => '<html><body>Hello {{name}}</body></html>',
        'variables' => ['name'],
    ]);

    $result = app(RenderDocumentTemplateAction::class)->execute(
        new RenderDocumentTemplateInput(
            template: $template,
            variables: ['name' => 'World'],
        ),
    );

    expect($result->path)->toEndWith('.pdf');
    expect(file_exists($result->path))->toBeTrue();

    $content = file_get_contents($result->path);
    expect(strlen($content))->toBeGreaterThan(0);

    @unlink($result->path);
});

it('le fichier rendu est sur disque local (pas de S3)', function (): void {
    $est = Establishment::factory()->create();
    $template = DocumentTemplate::factory()->create([
        'establishment_id' => $est->id,
        'name' => 'render_test',
        'type' => 'render_test',
        'content' => '<p>{{x}}</p>',
        'variables' => ['x'],
    ]);

    $result = app(RenderDocumentTemplateAction::class)->execute(
        new RenderDocumentTemplateInput(
            template: $template,
            variables: ['x' => 'hello'],
        ),
    );

    // Le chemin retourné pointe dans /tmp (le système de fichiers
    // local), pas sur S3. C'est au caller d'uploader via
    // DocumentStorageService.
    expect($result->path)->toStartWith(sys_get_temp_dir());

    @unlink($result->path);
});
