<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Models\SubscriptionInvoice;
use App\Domain\Support\BaseAction;
use Spatie\Browsershot\Browsershot;

/**
 * Chantier 15 (lot 6) — génère le PDF d'une facture SaaS.
 *
 * Même mécanisme que `App\Domain\Billing\Actions\GenerateInvoicePdfAction`
 * (Browsershot, Chromium headless) : fichier idempotent adressé par
 * id de facture, repli texte si Chromium est indisponible (sandbox
 * de développement).
 */
final class GenerateSubscriptionInvoicePdfAction extends BaseAction
{
    public function execute(SubscriptionInvoice $invoice): string
    {
        $invoice = $invoice->fresh(['subscription.group', 'subscription.plan', 'creditNotes']) ?? $invoice;

        $directory = storage_path('app/pdfs/subscription-invoices/' . substr($invoice->id, 0, 2));
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        $outputPath = $directory . '/' . $invoice->id . '.pdf';

        if (file_exists($outputPath)) {
            return $outputPath;
        }

        $html = view('pdf.subscription-invoice', ['invoice' => $invoice])->render();

        try {
            Browsershot::html($html)
                ->format('A4')
                ->margins(18, 18, 22, 18, 'mm')
                ->save($outputPath);
        } catch (\Throwable $e) {
            $placeholder = "PDF generation unavailable: {$e->getMessage()}\n\n"
                . $this->textFallback($invoice);
            file_put_contents($outputPath, $placeholder);
        }

        return $outputPath;
    }

    private function textFallback(SubscriptionInvoice $invoice): string
    {
        $lines = '';
        foreach ($invoice->line_items ?? [] as $line) {
            $lines .= sprintf(
                "  - %s x %s @ %s %s  =  %s %s\n",
                $line['label'] ?? '?',
                $line['quantity'] ?? 1,
                number_format((float) ($line['unit_price'] ?? 0), 2, '.', ' '),
                $invoice->currency,
                number_format((float) ($line['amount'] ?? 0), 2, '.', ' '),
                $invoice->currency,
            );
        }

        return sprintf(
            "Facture SaaS %s\nDate d'émission : %s\nGroupe : %s\n\nLignes :\n%s\nTotal : %s %s\n",
            $invoice->number,
            $invoice->issued_at ?? '?',
            $invoice->subscription?->group?->name ?? '?',
            $lines,
            number_format((float) $invoice->total, 2, '.', ' '),
            $invoice->currency,
        );
    }
}
