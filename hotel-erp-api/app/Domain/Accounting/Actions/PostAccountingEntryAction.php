<?php

declare(strict_types=1);

namespace App\Domain\Accounting\Actions;

use App\Domain\Accounting\Enums\JournalType;
use App\Domain\Accounting\Models\AccountingEntry;
use App\Domain\Accounting\Models\AccountingJournal;
use App\Domain\Accounting\Models\ChartOfAccount;
use App\Domain\Support\BaseAction;
use RuntimeException;

/**
 * Post a double-entry posting. Validates that the posting balances
 * to zero (Σdebit = Σcredit) and persists both entries in one
 * transaction. Returns the pair as a tuple.
 *
 * Money is sacred → debit_cents + credit_cents are int (no float).
 *
 * @param  array<int, array{account_code: string, debit_cents?: int, credit_cents?: int, label: string, source_module?: string|null, source_id?: string|null}>  $lines
 */
final class PostAccountingEntryAction extends BaseAction
{
    /**
     * @param  array{
     *     establishment_id: string,
     *     journal_code: string,
     *     fiscal_year: int,
     *     fiscal_month: int,
     *     entry_date: string,
     *     lines: array<int, array{account_code: string, debit_cents?: int, credit_cents?: int, label: string}>,
     *     document_ref?: string|null,
     *     actor_user_id: string|null,
     * }  $input
     * @return array{debit: AccountingEntry, credit: AccountingEntry}
     */
    public function execute(array $input): array
    {
        return $this->transaction(function () use ($input): array {
            $lines = $input['lines'];
            if (count($lines) < 2) {
                throw new RuntimeException('A posting requires at least two lines (debit + credit).');
            }
            $sumDebit = 0;
            $sumCredit = 0;
            foreach ($lines as $l) {
                $sumDebit += (int) ($l['debit_cents'] ?? 0);
                $sumCredit += (int) ($l['credit_cents'] ?? 0);
            }
            if ($sumDebit !== $sumCredit || $sumDebit === 0) {
                throw new RuntimeException(sprintf(
                    'Posting does not balance: debit=%d, credit=%d.',
                    $sumDebit, $sumCredit,
                ));
            }

            $journal = AccountingJournal::query()
                ->where('establishment_id', $input['establishment_id'])
                ->where('code', $input['journal_code'])
                ->first();
            if ($journal === null) {
                throw new RuntimeException("Journal '{$input['journal_code']}' not configured.");
            }

            $created = [];
            foreach ($lines as $l) {
                $account = ChartOfAccount::query()
                    ->where('establishment_id', $input['establishment_id'])
                    ->where('code', $l['account_code'])
                    ->first();
                if ($account === null) {
                    throw new RuntimeException("Account '{$l['account_code']}' not configured in chart of accounts.");
                }
                $created[] = AccountingEntry::create([
                    'establishment_id' => $input['establishment_id'],
                    'journal_id' => $journal->id,
                    'account_id' => $account->id,
                    'debit_cents' => (int) ($l['debit_cents'] ?? 0),
                    'credit_cents' => (int) ($l['credit_cents'] ?? 0),
                    'entry_date' => $input['entry_date'],
                    'document_ref' => $input['document_ref'] ?? null,
                    'label' => $l['label'],
                    'validated' => false,
                    'fiscal_year' => $input['fiscal_year'],
                    'fiscal_month' => $input['fiscal_month'],
                    'source_module' => $l['source_module'] ?? null,
                    'source_id' => $l['source_id'] ?? null,
                ]);
            }

            return ['debit' => $created[0], 'credit' => $created[1]];
        });
    }
}