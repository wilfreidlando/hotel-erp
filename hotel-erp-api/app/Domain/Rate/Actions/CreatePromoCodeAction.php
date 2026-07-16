<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Actions\Inputs\CreatePromoCodeInput;
use App\Domain\Rate\Events\PromoCodeCreated;
use App\Domain\Rate\Models\PromoCode;
use App\Domain\Support\BaseAction;

final class CreatePromoCodeAction extends BaseAction
{
    public function execute(CreatePromoCodeInput $input): PromoCode
    {
        return $this->transaction(function () use ($input): PromoCode {
            $code = PromoCode::create([
                'establishment_id' => $input->establishment_id,
                'code' => $input->code,
                'description' => $input->description,
                'discount_kind' => $input->discount_kind,
                'discount_value' => $input->discount_value,
                'currency' => $input->currency,
                'min_nights' => $input->min_nights,
                'min_total' => $input->min_total,
                'valid_from' => $input->valid_from,
                'valid_until' => $input->valid_until,
                'max_uses_per_booking' => $input->max_uses_per_booking,
                'max_total_uses' => $input->max_total_uses,
                'room_category_ids' => $input->room_category_ids,
                'rate_plan_ids' => $input->rate_plan_ids,
                'is_active' => $input->is_active,
            ]);

            $this->emit(new PromoCodeCreated($code));

            return $code;
        });
    }
}
