<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Actions;

use App\Domain\RoomCategory\Actions\Inputs\CreateUpgradeRuleInput;
use App\Domain\RoomCategory\Models\CategoryUpgradeRule;
use App\Domain\Support\BaseAction;

/**
 * Creates a sur-classification rule between two room categories.
 *
 * Vol.1 §Module 3:
 *   "Règles de sur-classification (upgrade) et de rétrogradation
 *    entre catégories."
 */
final class CreateUpgradeRuleAction extends BaseAction
{
    public function execute(CreateUpgradeRuleInput $input): CategoryUpgradeRule
    {
        return $this->transaction(function () use ($input): CategoryUpgradeRule {
            return CategoryUpgradeRule::create([
                'from_category_id' => $input->from_category_id,
                'to_category_id' => $input->to_category_id,
                'surcharge_type' => $input->surcharge_type,
                'surcharge_value' => $input->surcharge_value,
                'auto_propose' => $input->auto_propose,
                'priority' => $input->priority,
                'is_active' => $input->is_active,
            ]);
        });
    }
}
