<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Actions\Inputs\CreateGroupInput;
use App\Domain\Establishment\Models\Group;
use App\Domain\Support\BaseAction;

/**
 * Creates a new top-level Group (the root of the multi-tenant tree).
 *
 * Groups are global — they are NOT scoped by establishment. They live
 * above the RLS boundary and are protected by the GroupPolicy.
 */
final class CreateGroupAction extends BaseAction
{
    public function execute(CreateGroupInput $input): Group
    {
        return $this->transaction(function () use ($input): Group {
            return Group::create([
                'name' => $input->name,
                'legal_name' => $input->legal_name,
                'tax_id' => $input->tax_id,
                'country_code' => $input->country_code,
                'status' => 'active',
                'settings' => $input->settings,
            ]);
        });
    }
}
