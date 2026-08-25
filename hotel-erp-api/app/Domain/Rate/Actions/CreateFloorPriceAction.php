<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Actions\Inputs\CreateFloorPriceInput;
use App\Domain\Rate\Models\FloorPrice;
use App\Domain\Support\BaseAction;

final class CreateFloorPriceAction extends BaseAction
{
    public function execute(CreateFloorPriceInput $input): FloorPrice
    {
        return $this->transaction(function () use ($input): FloorPrice {
            return FloorPrice::updateOrCreate(
                [
                    'establishment_id' => $input->establishment_id,
                    'room_category_id' => $input->room_category_id,
                    'rate_period_id' => $input->rate_period_id,
                ],
                [
                    'floor_price' => $input->floor_price,
                    'currency' => $input->currency,
                ],
            );
        });
    }
}
