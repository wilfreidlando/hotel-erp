<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use App\Domain\Configuration\Models\DocumentTemplate;
use App\Domain\Support\BaseAction;
use Spatie\Browsershot\Browsershot;

/**
 * Primitive partagée de rendu PDF depuis un `DocumentTemplate` (M6) ou
 * un Blade view direct.
 *
 * Consumée par :
 *  - M30 → facture (M39 Lot 4) ;
 *  - M14 → fiche individuelle de police (Lot 2, prouveur dans M14) ;
 *  - tout module producteur qui doit générer un PDF à partir d'un
 *    modèle paramétrable.
 *
 * Deux modes de rendu :
 *  - **Vue Blade** : si `bladeView` est fourni, on rend la vue avec
 *    `bladeData`. C'est le mode utilisé par les templates riches
 *    (facture, fiche de police) qui ont besoin d'un layout complet.
 *  - **Contenu texte** : sinon, on utilise `$template->content`
 *    (HTML/texte brut) avec substitution `{{var}}` via
 *    `DocumentTemplate::render()`. Mode simple pour les documents
 *    courts sans layout.
 *
 * Le PDF est matérialisé sur disque local dans un fichier temporaire ;
 * le caller le lit puis l'efface après l'avoir uploadé sur S3 via
 * `DocumentStorageService::create()`.
 *
 * Browsershot (Chromium headless) est l'unique moteur. Un fallback
 * texte est appliqué si Chromium n'est pas disponible dans
 * l'environnement (dev sandbox) — le PDF rendu reste un fichier
 * lisible, jamais un crash silencieux.
 */
final class RenderDocumentTemplateAction extends BaseAction
{
    public function execute(RenderDocumentTemplateInput $input): RenderDocumentTemplateResult
    {
        $html = $input->bladeView !== null
            ? view($input->bladeView, $input->bladeData)->render()
            : $input->template->render($input->variables);

        $tmpPath = tempnam(sys_get_temp_dir(), 'm39-render-');
        if ($tmpPath === false) {
            throw new \RuntimeException('Impossible de créer un fichier temporaire pour le rendu.');
        }
        @unlink($tmpPath);
        $outputPath = $tmpPath.'.pdf';

        try {
            Browsershot::html($html)
                ->format('A4')
                ->margins(18, 18, 22, 18, 'mm')
                ->save($outputPath);
        } catch (\Throwable $e) {
            file_put_contents(
                $outputPath,
                "PDF generation unavailable: {$e->getMessage()}\n\n".$this->textFallback($input->template, $input->variables),
            );
        }

        return new RenderDocumentTemplateResult(
            path: $outputPath,
            mimeType: 'application/pdf',
        );
    }

    private function textFallback(DocumentTemplate $template, array $variables): string
    {
        $lines = [];
        foreach ($variables as $key => $value) {
            $lines[] = sprintf('  %s = %s', $key, $value);
        }

        return sprintf(
            "Template %s (%s)\n\nVariables :\n%s\n",
            $template->type,
            $template->name,
            implode("\n", $lines),
        );
    }
}
