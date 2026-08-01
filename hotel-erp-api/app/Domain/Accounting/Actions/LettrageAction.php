<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Actions;

use App\Domain\Accounting\Models\AccountingEntry;
use App\Domain\Accounting\Models\AccountingLettering;
use App\Domain\Accounting\Models\ChartOfAccount;
use App\Domain\Support\BaseAction;
use RuntimeException;

/**
 * Lettrage — match debit entries against credit entries on the
 * same account. French accounting practice: a "lettrage" ties the
 * receivable against the corresponding receipt so the operator
 * knows which balances are still open.
 *
 * Strategy:
 *   - For a given (account, establishment), look for open debit and
 *     credit entries.
 *   - Pair them FIFO. If the amounts don't match exactly, mark the
 *     pair as `partial = true` and store the residual_cents.
 *   - Each entry can have multiple letterings (one per payment
 *     against an invoice for instance). We track residual_cents so
 *     the operator can see what's still open.
 *
 * Returns the list of created AccountingLettering rows.
 */
final class LettrageAction extends BaseAction
{
    /**
     * @return array<int, AccountingLettering>
     */
    public function execute(string $establishmentId, string $accountCode): array
    {
        return $this->transaction(function () use ($establishmentId, $accountCode): array {
            $account = ChartOfAccount::query()
                ->where('establishment_id', $establishmentId)
                ->where('code', $accountCode)
                ->firstOrFail();

            // Open debits (positive residual) and open credits (negative).
            // Already-lettered entries' residuals are tracked via
            // accounting_letterings.residual_cents.
            $debits = AccountingEntry::query()
                ->where('account_id', $account->id)
                ->where('debit_cents', '>', 0)
                ->orderBy('entry_date')
                ->get();

            $credits = AccountingEntry::query()
                ->where('account_id', $account->id)
                ->where('credit_cents', '>', 0)
                ->orderBy('entry_date')
                ->get();

            if ($debits->isEmpty() || $credits->isEmpty()) {
                throw new RuntimeException(sprintf(
                    'Cannot lettrage: no open debits/credits on account %s.',
                    $accountCode,
                ));
            }

            $created = [];
            $cIdx = 0;
            foreach ($debits as $debit) {
                $debitResidual = (int) $this->residualFor($debit);

                while ($debitResidual > 0 && $cIdx < $credits->count()) {
                    $credit = $credits[$cIdx];
                    $creditResidual = (int) $this->residualFor($credit);

                    if ($creditResidual <= 0) {
                        $cIdx++;
                        continue;
                    }

                    $matched = min($debitResidual, $creditResidual);
                    $partial = $matched < $debitResidual || $matched < $creditResidual;

                    $created[] = AccountingLettering::create([
                        'establishment_id' => $establishmentId,
                        'account_id' => $account->id,
                        'entry_id' => $debit->id,
                        'matched_at' => now(),
                        'partial' => $partial,
                        'residual_cents' => $matched,
                        'note' => sprintf('Auto-lettrage %s / %s', $debit->document_ref, $credit->document_ref),
                    ]);

                    $debitResidual -= $matched;
                    $creditResidual -= $matched;
                    if ($creditResidual <= 0) {
                        $cIdx++;
                    }
                }
            }

            return $created;
        });
    }

    private function residualFor(AccountingEntry $entry): int
    {
        $matched = (int) AccountingLettering::query()
            ->where('entry_id', $entry->id)
            ->sum('residual_cents');
        return (int) $entry->debit_cents + (int) $entry->credit_cents - $matched;
    }
}