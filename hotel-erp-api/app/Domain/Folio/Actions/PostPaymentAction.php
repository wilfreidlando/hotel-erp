<?php

declare(strict_types=1);

namespace App\Domain\Folio\Actions;

use App\Domain\Folio\Actions\Inputs\PostPaymentInput;
use App\Domain\Folio\Enums\FolioStatus;
use App\Domain\Folio\Events\FolioPaymentPosted;
use App\Domain\Folio\Models\Folio;
use App\Domain\Folio\Models\FolioPayment;
use App\Domain\Support\BaseAction;

/**
 * Records a payment against a folio. The actual {@see \App\Domain\Billing\Models\Payment}
 * is created upstream (via RecordPaymentAction) — this action only
 * creates the many-to-many junction and updates the running balance.
 *
 * Idempotency: the (folio_id, payment_id) pair is unique via the
 * (folio_id, payment_id) index; a duplicate insert throws a query
 * exception that callers can catch.
 */
final class PostPaymentAction extends BaseAction
{
    public function execute(PostPaymentInput $input): FolioPayment
    {
        return $this->transaction(function () use ($input): FolioPayment {
            $folio = Folio::query()
                ->where('id', $input->folio_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($folio->status !== FolioStatus::OPEN) {
                throw new \DomainException(
                    "Cannot post a payment to a {$folio->status->value} folio."
                );
            }

            $link = FolioPayment::create([
                'establishment_id' => $folio->establishment_id,
                'folio_id' => $folio->id,
                'payment_id' => $input->payment_id,
                'amount_cents' => $input->amount_cents,
                'currency' => $input->currency,
                'posted_at' => now(),
                'posted_by_user_id' => $input->posted_by_user_id,
            ]);

            $folio->applyPayment($input->amount_cents);

            $this->emit(new FolioPaymentPosted(
                folioPayment: $link,
                establishmentId: $folio->establishment_id,
            ));

            return $link;
        });
    }
}