<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use App\Domain\Configuration\Models\DocumentTemplate;

/**
 * Input du RenderDocumentTemplateAction.
 *
 * Deux modes de rendu (mutuellement exclusifs) :
 *  - `bladeView` fourni : on rend la vue Blade avec `bladeData` ;
 *  - `bladeView` null : on utilise `template->content` avec substitution
 *    `{{var}}` via `DocumentTemplate::render($variables)`.
 *
 * `template` est conservé pour l'audit et le typage, même quand le
 * rendu passe par Blade (le template porte la langue, le code, le
 * format, l'établissement).
 */
final readonly class RenderDocumentTemplateInput
{
    /**
     * @param  array<string, mixed>  $variables
     * @param  array<string, mixed>  $bladeData
     */
    public function __construct(
        public DocumentTemplate $template,
        public array $variables = [],
        public ?string $bladeView = null,
        public array $bladeData = [],
    ) {}
}
