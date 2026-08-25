<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Models\PromoCode;
use App\Domain\Rate\Models\PromoCodeRedemption;
use App\Domain\Support\BaseAction;

/**
 * Module 8 — Trace la consommation réelle d'un code promotionnel
 * (Chantier 28 — M8-É11). Appelée uniquement à la confirmation d'une
 * réservation dont le devis a validé un code via
 * {@see ApplyPromoCodeAction} — jamais au devis lui-même, pour ne pas
 * décompter le quota d'une réservation jamais confirmée.
 *
 * Verrouille la ligne `promo_codes` avant d'incrémenter
 * `current_uses` — deux confirmations concurrentes sur le dernier
 * usage disponible d'un code à quota limité ne doivent jamais toutes
 * les deux réussir.
 */
final class RedeemPromoCodeAction extends BaseAction
{
    public function execute(
        PromoCode $promoCode,
        string $reservationId,
        ?string $guestId,
        string $discountAmount,
        string $totalBefore,
        string $totalAfter,
    ): PromoCodeRedemption {
        return $this->transaction(function () use ($promoCode, $reservationId, $guestId, $discountAmount, $totalBefore, $totalAfter): PromoCodeRedemption {
            PromoCode::query()->whereKey($promoCode->id)->lockForUpdate()->firstOrFail();

            $promoCode->increment('current_uses');

            return PromoCodeRedemption::create([
                'promo_code_id' => $promoCode->id,
                'reservation_id' => $reservationId,
                'guest_id' => $guestId,
                'discount_amount' => $discountAmount,
                'reservation_total_before' => $totalBefore,
                'reservation_total_after' => $totalAfter,
                'redeemed_at' => now(),
            ]);
        });
    }
}
