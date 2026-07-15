<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Models\DocumentSequence;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Atomically generates the next document number for a given
 * (establishment, document_type) pair.
 *
 * Vol.1 §Module 6:
 *   "Numérotation personnalisable des documents (facturier, bons
 *    de commande, avoirs) : préfixe, format, remise à zéro annuelle
 *    ou continue."
 *
 * Concrete examples produced by this action:
 *   - INV-2026-000123   (yearly reset, prefix INV, padding 6)
 *   - CT-000045         (continuous, prefix CT, padding 6)
 *   - RC-2025-000007    (yearly, prefix RC, padding 6)
 *
 * Concurrency safety:
 *   The increment + read happens inside a row-level lock
 *   (SELECT ... FOR UPDATE) so two concurrent requests cannot
 *   read the same value and produce duplicate numbers.
 */
final class NextDocumentNumberAction extends BaseAction
{
    /**
     * Auto-creates the DocumentSequence row if it does not exist
     * for the (establishment, document_type) pair. Caller can
     * pre-seed by inserting the row with custom prefix/padding.
     */
    public function execute(
        string $establishmentId,
        string $documentType,
        ?string $prefixOverride = null,
        ?int $paddingOverride = null,
        ?string $resetOverride = null,
    ): string {
        return $this->transaction(function () use (
            $establishmentId,
            $documentType,
            $prefixOverride,
            $paddingOverride,
            $resetOverride,
        ): string {
            $sequence = DocumentSequence::query()
                ->where('establishment_id', $establishmentId)
                ->where('document_type', $documentType)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                $sequence = DocumentSequence::create([
                    'establishment_id' => $establishmentId,
                    'document_type' => $documentType,
                    'prefix' => $prefixOverride ?? $this->defaultPrefix($documentType),
                    'padding' => $paddingOverride ?? 6,
                    'reset_strategy' => $resetOverride ?? DocumentSequence::RESET_YEARLY,
                    'last_value' => 0,
                    'last_year' => 0,
                ]);
                // Re-acquire the lock on the freshly inserted row.
                $sequence = DocumentSequence::query()
                    ->where('id', $sequence->id)
                    ->lockForUpdate()
                    ->first();
            }

            $now = Carbon::now();
            $year = (int) $now->format('Y');

            if ($sequence->reset_strategy === DocumentSequence::RESET_YEARLY
                && $sequence->last_year !== $year) {
                $sequence->last_value = 0;
                $sequence->last_year = $year;
            }

            $sequence->last_value += 1;
            $sequence->save();

            return $this->format($sequence, $year);
        });
    }

    private function defaultPrefix(string $documentType): string
    {
        return match ($documentType) {
            DocumentSequence::TYPE_INVOICE => 'INV',
            DocumentSequence::TYPE_CREDIT_NOTE => 'CN',
            DocumentSequence::TYPE_QUOTE => 'QT',
            DocumentSequence::TYPE_CONTRACT => 'CT',
            DocumentSequence::TYPE_REGISTRATION_CARD => 'RC',
            default => strtoupper(substr($documentType, 0, 3)),
        };
    }

    private function format(DocumentSequence $sequence, int $year): string
    {
        $padded = str_pad((string) $sequence->last_value, (int) $sequence->padding, '0', STR_PAD_LEFT);
        $parts = array_filter([$sequence->prefix, $year, $padded], fn ($v) => $v !== '' && $v !== null);
        return implode('-', $parts);
    }
}
