<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Models\SubscriptionInvoiceSequence;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Génère le prochain numéro de facture (ou d'avoir) SaaS,
 * atomiquement, sans trou ni doublon (règle argent du dépôt).
 *
 * Même mécanisme que `NextDocumentNumberAction` (Module 6, verrou
 * de ligne `SELECT ... FOR UPDATE` — deux requêtes concurrentes ne
 * peuvent jamais lire la même valeur) mais une **série globale par
 * type de document**, tous groupes clients confondus : c'est la
 * comptabilité propre de l'éditeur, pas un document par
 * établissement.
 */
final class NextSubscriptionInvoiceNumberAction extends BaseAction
{
    public function execute(string $documentType = SubscriptionInvoiceSequence::TYPE_INVOICE): string
    {
        return $this->transaction(function () use ($documentType): string {
            $sequence = SubscriptionInvoiceSequence::query()
                ->where('document_type', $documentType)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                $sequence = SubscriptionInvoiceSequence::create([
                    'document_type' => $documentType,
                    'prefix' => $documentType === SubscriptionInvoiceSequence::TYPE_CREDIT_NOTE ? 'CN' : 'INV',
                    'padding' => 6,
                    'reset_strategy' => SubscriptionInvoiceSequence::RESET_YEARLY,
                    'last_value' => 0,
                    'last_year' => 0,
                ]);
                $sequence = SubscriptionInvoiceSequence::query()
                    ->where('id', $sequence->id)
                    ->lockForUpdate()
                    ->first();
            }

            $year = (int) Carbon::now()->format('Y');

            if ($sequence->reset_strategy === SubscriptionInvoiceSequence::RESET_YEARLY
                && $sequence->last_year !== $year) {
                $sequence->last_value = 0;
                $sequence->last_year = $year;
            }

            $sequence->last_value += 1;
            $sequence->save();

            $padded = str_pad((string) $sequence->last_value, (int) $sequence->padding, '0', STR_PAD_LEFT);

            return implode('-', array_filter([$sequence->prefix, $year, $padded], fn ($v) => $v !== '' && $v !== null));
        });
    }
}
