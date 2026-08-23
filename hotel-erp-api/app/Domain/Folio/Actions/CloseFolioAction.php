<?php

declare(strict_types=1);

namespace App\Domain\Folio\Actions;

use App\Domain\Folio\Enums\FolioStatus;
use App\Domain\Folio\Events\FolioClosed;
use App\Domain\Folio\Exceptions\FolioAlreadyClosedException;
use App\Domain\Folio\Exceptions\FolioNotBalancedException;
use App\Domain\Folio\Models\Folio;
use App\Domain\Support\BaseAction;

/**
 * Closes a folio once the balance is exactly zero. The check is strict:
 * any non-zero balance (positive OR negative — overpayment is also
 * blocked) raises FolioNotBalancedException.
 *
 * Idempotent: re-calling on an already-closed folio throws
 * FolioAlreadyClosedException (we refuse silent no-ops — the caller
 * should know the folio was already closed).
 */
final class CloseFolioAction extends BaseAction
{
    public function execute(string $folioId, string $actorUserId): Folio
    {
        return $this->transaction(function () use ($folioId, $actorUserId): Folio {
            $folio = Folio::query()
                ->where('id', $folioId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($folio->status === FolioStatus::CLOSED) {
                throw FolioAlreadyClosedException::forFolio($folioId);
            }
            if ($folio->status === FolioStatus::CANCELLED) {
                throw new \DomainException("Cannot close a cancelled folio ({$folioId}).");
            }

            if (! $folio->isBalanced()) {
                throw FolioNotBalancedException::forFolio(
                    $folioId,
                    $folio->balance_cents,
                    $folio->currency,
                    $folio->establishment_id,
                );
            }

            $folio->update([
                'status' => FolioStatus::CLOSED->value,
                'closed_at' => now(),
                'closed_by_user_id' => $actorUserId,
            ]);

            $fresh = $folio->fresh();

            $this->emit(new FolioClosed(
                folio: $fresh,
                establishmentId: $fresh->establishment_id,
            ));

            return $fresh;
        });
    }
}