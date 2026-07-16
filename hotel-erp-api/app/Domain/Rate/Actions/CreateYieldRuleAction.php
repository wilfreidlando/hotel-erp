<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Actions\Inputs\CreateYieldRuleInput;
use App\Domain\Rate\Events\YieldRuleCreated;
use App\Domain\Rate\Models\YieldRule;
use App\Domain\Support\BaseAction;

final class CreateYieldRuleAction extends BaseAction
{
    public function execute(CreateYieldRuleInput $input): YieldRule
    {
        return $this->transaction(function () use ($input): YieldRule {
            $rule = YieldRule::create([
                'establishment_id' => $input->establishment_id,
                'name' => $input->name,
                'room_category_ids' => $input->room_category_ids,
                'condition_kind' => $input->condition_kind,
                'condition_threshold' => $input->condition_threshold,
                'adjustment_kind' => $input->adjustment_kind,
                'adjustment_value' => $input->adjustment_value,
                'priority' => $input->priority,
                'is_active' => $input->is_active,
            ]);

            $this->emit(new YieldRuleCreated($rule));

            return $rule;
        });
    }
}
