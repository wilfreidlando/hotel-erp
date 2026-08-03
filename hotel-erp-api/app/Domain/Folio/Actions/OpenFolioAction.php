<?php

declare(strict_types=1);

namespace App\Domain\Folio\Actions;

use App\Domain\Folio\Actions\Inputs\OpenFolioInput;
use App\Domain\Folio\Enums\FolioStatus;
use App\Domain\Folio\Events\FolioOpened;
use App\Domain\Folio\Models\Folio;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;

/**
 * Sprint B1 — HOTFIX-CHECKLIST.md#c1.
 *
 * Opens a new {@see Folio} for a guest arriving at the establishment.
 * Idempotent on (establishment_id, reservation_id) — a re-call for
 * the same reservation returns the existing folio instead of creating
 * a duplicate (per the unique constraint on the table).
 *
 * The action is also offline-first (ADR-0004): it allocates a
 * Lamport seq, optionally flags `created_offline`, and is fully
 * reconcilable by the sync upload pipeline.
 */
final class OpenFolioAction extends BaseAction
{
    public function __construct(
        private readonly LamportClock $lamportClock,
    ) {}

    public function execute(OpenFolioInput $input): Folio
    {
        return $this->transaction(function () use ($input): Folio {
            // HOTFIX-CHECKLIST Sprint HF1 T11: idempotency_key takes
            // precedence over (establishment_id, reservation_id) so a
            // network retry with the same key never creates a duplicate.
            if ($input->idempotency_key !== null && $input->idempotency_key !== '') {
                $byKey = Folio::query()
                    ->where('idempotency_key', $input->idempotency_key)
                    ->where('establishment_id', $input->establishment_id)
                    ->first();
                if ($byKey !== null) {
                    return $byKey;
                }
            }

            $folioType = $input->folio_type ?? 'GUEST';
            $existing = Folio::query()
                ->where('establishment_id', $input->establishment_id)
                ->where('reservation_id', $input->reservation_id)
                ->where('folio_type', $folioType)
                ->first();
            if ($existing !== null) {
                return $existing;
            }

            $lamportSeq = $this->lamportClock->next(
                $input->establishment_id,
                'folios',
            );

            $folio = Folio::create([
                'establishment_id' => $input->establishment_id,
                'reservation_id' => $input->reservation_id,
                'guest_id' => $input->guest_id,
                'folio_type' => $folioType,
                'city_ledger_account_id' => $input->city_ledger_account_id ?? null,
                'status' => FolioStatus::OPEN->value,
                'currency' => $input->currency,
                'balance_cents' => 0,
                'opened_at' => now(),
                'opened_by_user_id' => $input->opened_by_user_id,
                'lamport_seq' => max($lamportSeq, 1),
                'created_offline' => $input->created_offline,
                'terminal_id' => $input->terminal_id,
                'synced_at' => $input->created_offline ? null : now(),
                'idempotency_key' => $input->idempotency_key,
            ]);

            $this->emit(new FolioOpened(
                folio: $folio->fresh(),
                establishmentId: $input->establishment_id,
            ));

            return $folio->fresh();
        });
    }
}