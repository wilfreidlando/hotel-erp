<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Exceptions\InvalidPromoCodeException;
use App\Domain\Rate\Exceptions\PromoCodeFloorViolationException;
use App\Domain\Rate\Models\PromoCode;
use App\Domain\Support\BaseAction;
use Carbon\CarbonImmutable;

/**
 * Module 8 — Application d'un code promotionnel à un devis (M8-14/15,
 * Chantier 28 — M8-É11 : `PromoCode` était un CRUD sans aucun effet
 * réel, confirmé par recherche exhaustive avant ce chantier).
 *
 * Pure — ne lit que la base, n'écrit jamais. Le décompte de quota
 * (`current_uses`) et la trace (`promo_code_redemptions`) sont portés
 * par {@see RedeemPromoCodeAction}, appelée uniquement à la
 * confirmation d'une réservation (pas ici) — un devis jamais
 * transformé en réservation ne doit jamais consommer le quota d'un
 * code.
 */
final class ApplyPromoCodeAction extends BaseAction
{
    /**
     * @return array{promo_code: PromoCode, discount: string}
     */
    public function execute(
        string $establishmentId,
        string $code,
        int $nights,
        string $eligibleSubtotal,
        ?string $ratePlanId,
        ?string $roomCategoryId,
        string $floorSum,
    ): array {
        $promoCode = PromoCode::query()
            ->where('establishment_id', $establishmentId)
            ->where('code', $code)
            ->first();

        if ($promoCode === null) {
            throw new InvalidPromoCodeException(sprintf("Le code promotionnel '%s' est introuvable.", $code));
        }

        if (! $promoCode->isValidOn(CarbonImmutable::now())) {
            throw new InvalidPromoCodeException(sprintf("Le code promotionnel '%s' n'est plus valide.", $code));
        }

        if (! $promoCode->hasQuotaLeft()) {
            throw new InvalidPromoCodeException(sprintf("Le code promotionnel '%s' a atteint son quota d'utilisations.", $code));
        }

        if ($nights < $promoCode->min_nights) {
            throw new InvalidPromoCodeException(sprintf(
                "Le code promotionnel '%s' exige un séjour d'au moins %d nuit(s).",
                $code,
                $promoCode->min_nights,
            ));
        }

        if ($promoCode->min_total !== null && bccomp($eligibleSubtotal, (string) $promoCode->min_total, 4) < 0) {
            throw new InvalidPromoCodeException(sprintf(
                "Le code promotionnel '%s' exige un montant minimum de %s.",
                $code,
                (string) $promoCode->min_total,
            ));
        }

        $ratePlanScope = $promoCode->rate_plan_ids ?? [];
        if ($ratePlanId !== null && count($ratePlanScope) > 0 && ! in_array($ratePlanId, $ratePlanScope, true)) {
            throw new InvalidPromoCodeException(sprintf("Le code promotionnel '%s' ne s'applique pas à ce plan tarifaire.", $code));
        }

        $categoryScope = $promoCode->room_category_ids ?? [];
        if ($roomCategoryId !== null && count($categoryScope) > 0 && ! in_array($roomCategoryId, $categoryScope, true)) {
            throw new InvalidPromoCodeException(sprintf("Le code promotionnel '%s' ne s'applique pas à cette catégorie de chambre.", $code));
        }

        $discount = match ($promoCode->discount_kind) {
            PromoCode::KIND_PERCENT => bcmul($eligibleSubtotal, bcdiv((string) $promoCode->discount_value, '100', 4), 4),
            PromoCode::KIND_FIXED_AMOUNT => (string) $promoCode->discount_value,
            default => '0.0000',
        };

        // Jamais plus que le sous-total éligible — une remise fixe
        // supérieure au montant du séjour ne le rend pas négatif.
        if (bccomp($discount, $eligibleSubtotal, 4) > 0) {
            $discount = $eligibleSubtotal;
        }

        // M8-15 — le plancher prime toujours, y compris sur une
        // promotion : le sous-total après réduction ne peut jamais
        // descendre sous la somme des planchers résolus pour le séjour.
        $afterDiscount = bcsub($eligibleSubtotal, $discount, 4);
        if (bccomp($afterDiscount, $floorSum, 4) < 0) {
            throw new PromoCodeFloorViolationException(sprintf(
                "Le code promotionnel '%s' ferait descendre le prix sous le seuil de rentabilité du séjour.",
                $code,
            ));
        }

        return ['promo_code' => $promoCode, 'discount' => $discount];
    }
}
