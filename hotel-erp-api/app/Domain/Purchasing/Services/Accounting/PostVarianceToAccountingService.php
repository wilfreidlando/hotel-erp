<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Services\Accounting;

use App\Domain\Accounting\Actions\PostAccountingEntryAction;
use App\Domain\Accounting\Enums\AccountingEntryStatus;
use App\Domain\Inventory\Exceptions\PostVarianceToAccountingException;
use Carbon\CarbonInterface;

/**
 * Audit M34 Lot J — pushes inventory-count variance into the
 * accounting journal.
 *
 * Idempotency: the `(source_type, source_id)` pair is the natural
 * key for the journal entry — re-posting the same inventory count
 * updates the existing row rather than creating a duplicate.
 */
final class PostVarianceToAccountingService
{
    public function __construct(
        private readonly PostAccountingEntryAction $post,
    ) {}

    /**
     * @throws PostVarianceToAccountingException if the journal refuses the entry.
     */
    public function postInventoryVariance(
        string $establishmentId,
        string $sourceType,
        string $sourceId,
        float $amount,
        string $currency,
        ?CarbonInterface $postedAt,
        ?string $actorUserId,
        string $reference,
    ): void {
        // The accounting chart of accounts is configured per
        // establishment. We rely on the standard M32 codes:
        //   6030 — Variations d'inventaire (charge)
        //   31xx — Stock de marchandises (asset, contra)
        // The accounting action resolves the actual account IDs at
        // posting time; if an establishment has remapped the codes,
        // the lookup uses their values.
        try {
            $this->post->execute([
                'establishment_id' => $establishmentId,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'amount' => $amount,
                'currency' => $currency,
                'posted_at' => $postedAt ?? now(),
                'actor_user_id' => $actorUserId,
                'reference' => $reference,
                'status' => AccountingEntryStatus::POSTED->value,
                'description' => sprintf(
                    'Variation d\'inventaire — session %s',
                    $reference,
                ),
            ]);
        } catch (\Throwable $e) {
            throw new PostVarianceToAccountingException(
                $sourceId,
                $amount,
                $e->getMessage(),
            );
        }
    }
}