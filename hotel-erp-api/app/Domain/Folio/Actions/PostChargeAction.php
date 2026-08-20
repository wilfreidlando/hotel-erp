<?php

declare(strict_types=1);

namespace App\Domain\Folio\Actions;

use App\Domain\Folio\Actions\Inputs\PostChargeInput;
use App\Domain\Folio\Enums\FolioStatus;
use App\Domain\Folio\Events\FolioChargePosted;
use App\Domain\Folio\Models\Folio;
use App\Domain\Folio\Models\FolioCharge;
use App\Domain\Support\BaseAction;

/**
 * Posts a single charge to a {@see Folio}. The charge is append-only:
 * corrections post a reverse charge, never an UPDATE.
 *
 * The folio balance is updated in the same transaction so the running
 * sum is always consistent with the underlying line items.
 */
final class PostChargeAction extends BaseAction
{
    public function execute(PostChargeInput $input): FolioCharge
    {
        return $this->transaction(function () use ($input): FolioCharge {
            // Chantier 5, Lot 3 (ADR-0049) — même patron que
            // OpenFolioAction : une clé déjà vue renvoie la charge
            // existante plutôt que d'en reposter une seconde. Sans ça,
            // une remontée hors-ligne rejouée après coupure aurait pu
            // facturer deux fois le même supplément.
            if ($input->idempotency_key !== null && $input->idempotency_key !== '') {
                $byKey = FolioCharge::query()
                    ->where('idempotency_key', $input->idempotency_key)
                    ->first();
                if ($byKey !== null) {
                    return $byKey;
                }
            }

            $folio = Folio::query()
                ->where('id', $input->folio_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($folio->status !== FolioStatus::OPEN) {
                throw new \DomainException(
                    "Cannot post a charge to a {$folio->status->value} folio."
                );
            }

            $totalCents = $input->unit_price_cents * $input->quantity;

            $charge = FolioCharge::create([
                'establishment_id' => $folio->establishment_id,
                'folio_id' => $folio->id,
                'pos_sale_line_id' => $input->source_refs['pos_sale_line_id'] ?? null,
                'reservation_line_id' => $input->source_refs['reservation_line_id'] ?? null,
                'spa_booking_id' => $input->source_refs['spa_booking_id'] ?? null,
                'minibar_consumption_id' => $input->source_refs['minibar_consumption_id'] ?? null,
                'service_order_id' => $input->source_refs['service_order_id'] ?? null,
                'description' => $input->description,
                'quantity' => $input->quantity,
                'unit_price_cents' => $input->unit_price_cents,
                'total_cents' => $totalCents,
                'tax_id' => $input->tax_id,
                'occurred_at' => now(),
                'posted_by_user_id' => $input->posted_by_user_id,
                'source' => $input->source?->value,
                'source_reference' => $input->source_reference,
                'idempotency_key' => $input->idempotency_key,
            ]);

            $folio->applyCharge($totalCents);

            $this->emit(new FolioChargePosted(
                charge: $charge,
                establishmentId: $folio->establishment_id,
            ));

            return $charge;
        });
    }
}