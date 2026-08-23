<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Accounting;

use App\Domain\Accounting\Actions\LettrageAction;
use App\Domain\Accounting\Actions\PostAccountingEntryAction;
use App\Domain\Accounting\Models\AccountingEntry;
use App\Domain\Accounting\Models\AccountingJournal;
use App\Domain\Accounting\Models\AccountingLettering;
use App\Domain\Accounting\Models\ChartOfAccount;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sprint C4 — M32 (Comptabilité) controller.
 *
 *   GET /accounting/chart-of-accounts        — full PCG tree
 *   GET /accounting/general-ledger?...       — entries filtered by account + period
 *   GET /accounting/trial-balance?...        — Σdebit / Σcredit per account
 *   GET /accounting/journal/{id}?...         — entries in a single journal
 *   POST /accounting/lettrage/{accountCode} — auto-pair debit ↔ credit
 *   POST /accounting/entries                — post a manual posting
 *   GET /accounting/export/fec?...           — export FEC for the fiscal year
 */
final class AccountingController extends Controller
{
    public function __construct(
        private readonly PostAccountingEntryAction $post,
        private readonly LettrageAction $lettrage,
    ) {}

    /**
     * Chantier 10 (23 août 2026) — les six méthodes de ce contrôleur
     * lisaient l'établissement courant depuis l'en-tête
     * `X-Establishment-Id`, fourni par l'appelant et jamais vérifié :
     * une valeur absente/vide faisait planter la requête (cast UUID
     * PostgreSQL sur `''`, 500 — trouvé en vérifiant réellement le
     * Chantier 10, aucun appel authentique n'envoie cet en-tête). La
     * combinaison avec le scope tenant global (`BelongsToTenant` sur
     * `ChartOfAccount`/`AccountingEntry`/`AccountingJournal`)
     * empêchait déjà une fuite inter-établissement de fait (les deux
     * clauses `establishment_id` sont en ET), mais reposer sur une
     * valeur non fiable pour filtrer des données financières reste
     * l'anti-patron déjà corrigé pour `GuestPreferenceController`
     * (Chantier 24) — remplacé par la source faisant autorité, posée
     * par `ScopeToCurrentEstablishment`. `showJournal` ne filtrait
     * même pas explicitement par établissement (comptait entièrement
     * sur le scope global, sans la défense en profondeur à deux
     * niveaux exigée ailleurs dans ce dépôt) — corrigé aussi.
     */
    private function currentEstablishmentId(Request $request): string
    {
        return (string) $request->attributes->get('current_establishment_id', '');
    }

    public function chartOfAccounts(Request $request): JsonResponse
    {
        $estId = $this->currentEstablishmentId($request);
        $accounts = ChartOfAccount::query()
            ->where('establishment_id', $estId)
            ->orderBy('code')
            ->get();
        return response()->json(['data' => $accounts]);
    }

    public function generalLedger(Request $request): JsonResponse
    {
        $estId = $this->currentEstablishmentId($request);
        $entries = AccountingEntry::query()
            ->where('establishment_id', $estId)
            ->when($request->query('account_code'), function ($q, $code) use ($estId) {
                $account = ChartOfAccount::query()
                    ->where('establishment_id', $estId)
                    ->where('code', $code)
                    ->first();
                if ($account !== null) {
                    $q->where('account_id', $account->id);
                }
            })
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('entry_date', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('entry_date', '<=', $d))
            ->when($request->query('fiscal_year'), fn ($q, $y) => $q->where('fiscal_year', (int) $y))
            ->orderBy('entry_date')
            ->orderBy('id')
            ->with('account', 'journal')
            ->get();
        return response()->json(['data' => $entries]);
    }

    public function trialBalance(Request $request): JsonResponse
    {
        $estId = $this->currentEstablishmentId($request);
        $fiscalYear = (int) $request->query('fiscal_year', now()->year);

        $rows = AccountingEntry::query()
            ->where('establishment_id', $estId)
            ->where('fiscal_year', $fiscalYear)
            ->selectRaw('account_id, SUM(debit_cents) AS d, SUM(credit_cents) AS c')
            ->groupBy('account_id')
            ->get();

        $data = $rows->map(function ($row) use ($estId) {
            $account = ChartOfAccount::query()->find($row->account_id);
            return [
                'account_id' => $row->account_id,
                'account_code' => $account?->code,
                'account_label' => $account?->label,
                'account_type' => $account?->type?->value,
                'debit_cents' => (int) $row->d,
                'credit_cents' => (int) $row->c,
                'balance_cents' => (int) $row->d - (int) $row->c,
            ];
        });

        return response()->json(['data' => $data->values()]);
    }

    public function showJournal(Request $request, string $id): JsonResponse
    {
        $entries = AccountingEntry::query()
            ->where('establishment_id', $this->currentEstablishmentId($request))
            ->where('journal_id', $id)
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('entry_date', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('entry_date', '<=', $d))
            ->with('account')
            ->orderBy('entry_date')
            ->get();
        return response()->json(['data' => $entries]);
    }

    public function postEntry(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'establishment_id' => ['required', 'uuid'],
            'journal_code' => ['required', 'string', 'max:16'],
            'fiscal_year' => ['required', 'integer'],
            'fiscal_month' => ['required', 'integer', 'between:1,12'],
            'entry_date' => ['required', 'date'],
            'document_ref' => ['nullable', 'string', 'max:128'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_code' => ['required', 'string'],
            'lines.*.debit_cents' => ['nullable', 'integer', 'min:0'],
            'lines.*.credit_cents' => ['nullable', 'integer', 'min:0'],
            'lines.*.label' => ['required', 'string'],
        ]);

        try {
            $pair = $this->post->execute($validated);
        } catch (\RuntimeException $e) {
            return response()->json(['errors' => [['code' => 'UNBALANCED_POSTING', 'message' => $e->getMessage()]]], 422);
        }

        return response()->json(['data' => $pair]);
    }

    public function lettrage(Request $request, string $accountCode): JsonResponse
    {
        $estId = $this->currentEstablishmentId($request);
        try {
            $letterings = $this->lettrage->execute($estId, $accountCode);
        } catch (\RuntimeException $e) {
            return response()->json(['errors' => [['code' => 'LETTRAGE_FAILED', 'message' => $e->getMessage()]]], 422);
        }
        return response()->json(['data' => $letterings]);
    }

    /**
     * GET /accounting/export/fec — generate a FEC (Fichier des
     * Écritures Comptables) for the fiscal year. The FEC is a fixed-
     * width text file mandated by French tax law (BOI-CF-I-30).
     */
    public function exportFec(Request $request): StreamedResponse
    {
        $estId = $this->currentEstablishmentId($request);
        $fiscalYear = (int) $request->query('fiscal_year', now()->year);

        $entries = AccountingEntry::query()
            ->where('establishment_id', $estId)
            ->where('fiscal_year', $fiscalYear)
            ->with('account', 'journal')
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        $callback = function () use ($entries, $estId, $fiscalYear): void {
            $handle = fopen('php://output', 'w');
            // FEC header (per BOI-CF-I-30).
            fwrite($handle, sprintf(
                "%-13s%-14s%d\n",
                '1000000000001', // SIREN placeholder
                'FEC',            // FEC identifier
                $fiscalYear,
            ));
            foreach ($entries as $e) {
                fwrite($handle, sprintf(
                    "%-13s%-14s%-8s%-8s%-6s%-2d%-2d%-12d%-12d%-1d%-1d%-10d%-25s\n",
                    substr(str_replace('-', '', $estId), 0, 13),
                    str_pad(substr($e->journal->code ?? 'OD', 0, 14), 14),
                    str_pad($e->account->code ?? '', 8),
                    str_pad($e->document_ref ?? '', 8),
                    str_pad($e->fiscal_year, 6, '0', STR_PAD_LEFT),
                    (int) ($e->fiscal_year % 100),
                    (int) $e->fiscal_month,
                    (int) $e->debit_cents,
                    (int) $e->credit_cents,
                    $e->reverses_entry_id ? 'X' : ' ',
                    $e->validated ? 'V' : ' ',
                    $e->id ? substr(str_replace('-', '', $e->id), 0, 10) : '',
                    substr($e->label, 0, 25),
                ));
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/plain; charset=iso-8859-1',
            'Content-Disposition' => sprintf('attachment; filename="FEC_%d_%s.txt"', $fiscalYear, substr($estId, 0, 8)),
        ]);
    }
}