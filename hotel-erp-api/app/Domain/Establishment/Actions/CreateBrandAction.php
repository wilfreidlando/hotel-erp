<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Actions\Inputs\CreateBrandInput;
use App\Domain\Establishment\Models\Brand;
use App\Domain\Support\BaseAction;

/**
 * Creates a new Brand under a Group. The brand is the commercial
 * identity of one or more establishments (e.g. "Sunrise Resort").
 */
final class CreateBrandAction extends BaseAction
{
    public function execute(CreateBrandInput $input): Brand
    {
        return $this->transaction(function () use ($input): Brand {
            return Brand::create([
                'group_id' => $input->group_id,
                'name' => $input->name,
                'code' => $input->code,
                'description' => $input->description,
                'charter' => $input->charter,
                'status' => 'active',
            ]);
        });
    }
}
