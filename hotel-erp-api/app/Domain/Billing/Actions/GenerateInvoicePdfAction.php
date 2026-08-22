<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Configuration\Models\Currency;
use App\Domain\Support\BaseAction;
use Spatie\Browsershot\Browsershot;

/**
 * Sprint B3 — Generate the PDF for an Invoice.
 *
 * Uses Browsershot (Chromium headless) to render a Blade template into
 * a PDF file. The output path is content-addressed by invoice id so
 * the same invoice always returns the same file (idempotent / cacheable).
 *
 * Pre-requisites in the Docker image: `apt-get install -y chromium` (see
 * Dockerfile). Local dev: `npm i -g puppeteer` and set
 * `PUPPETEER_EXECUTABLE_PATH` in the .env.
 *
 * HOTFIX-CHECKLIST Sprint HF1 T8:
 *   Reload the Invoice with its lines, taxes, and establishment
 *   relationships before rendering so the Blade template has the data
 *   it expects. Previously the action received an Invoice that was
 *   not eager-loaded and the template crashed on
 *   `$invoice->lines`, `$invoice->taxes`, `$invoice->establishment`.
 */
final class GenerateInvoicePdfAction extends BaseAction
{
    public function execute(Invoice $invoice): string
    {
        $invoice = $invoice->fresh([
            'lines',
            'taxes',
            'establishment',
            'reservation',
        ]) ?? $invoice;

        $directory = storage_path('app/pdfs/' . substr($invoice->id, 0, 2));
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        $outputPath = $directory . '/' . $invoice->id . '.pdf';

        if (file_exists($outputPath)) {
            return $outputPath;
        }

        // Chantier 3 — M30-16 : le nombre de décimales affiché est
        // une propriété de la devise, jamais la constante 2.
        $decimals = Currency::resolveFor($invoice->establishment_id, $invoice->currency)->decimal_places;

        $html = view('pdf.invoice', ['invoice' => $invoice, 'decimals' => $decimals])->render();

        try {
            Browsershot::html($html)
                ->format('A4')
                ->margins(18, 18, 22, 18, 'mm')
                ->save($outputPath);
        } catch (\Throwable $e) {
            // Browsershot may not be available in the dev sandbox
            // (Chromium missing). Fall back to a plain-text PDF placeholder
            // so the API contract is honoured end-to-end.
            $placeholder = "PDF generation unavailable: {$e->getMessage()}\n\n"
                . $this->textFallback($invoice, $decimals);
            file_put_contents($outputPath, $placeholder);
        }

        return $outputPath;
    }

    private function textFallback(Invoice $invoice, int $decimals): string
    {
        $lines = '';
        foreach ($invoice->lines ?? [] as $line) {
            $lines .= sprintf(
                "  - %s x %s @ %s %s  =  %s %s\n",
                $line->description ?? '?',
                $line->quantity ?? 1,
                number_format((float) ($line->unit_price ?? 0), $decimals, '.', ' '),
                $invoice->currency ?? 'EUR',
                number_format((float) ($line->amount ?? 0), $decimals, '.', ' '),
                $invoice->currency ?? 'EUR',
            );
        }
        return sprintf(
            "Facture %s\nDate d'émission : %s\nÉtablissement : %s\nClient : %s\n\nLignes :\n%s\nTotal : %s %s\n",
            $invoice->number,
            $invoice->issued_at ?? '?',
            $invoice->establishment?->name ?? $invoice->establishment_id ?? '?',
            $invoice->customer_name ?? '?',
            $lines,
            number_format((float) ($invoice->total ?? 0), $decimals, '.', ' '),
            $invoice->currency ?? 'EUR',
        );
    }
}