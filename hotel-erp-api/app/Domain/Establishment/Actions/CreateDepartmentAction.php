<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Actions\Inputs\CreateDepartmentInput;
use App\Domain\Establishment\Models\Department;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Facades\DB;

/**
 * Creates a new Department inside an establishment.
 *
 * Enforces uniqueness: the (establishment_id, code) pair is unique at
 * the DB level; this action lets the unique-constraint violation
 * propagate as a 422 validation error (caught by the global handler).
 */
final class CreateDepartmentAction extends BaseAction
{
    public function execute(CreateDepartmentInput $input): Department
    {
        return $this->transaction(function () use ($input): Department {
            // Pre-check uniqueness in PHP to surface a clean 422.
            $exists = Department::query()
                ->where('establishment_id', $input->establishment_id)
                ->where('code', $input->code)
                ->withTrashed()
                ->exists();

            if ($exists) {
                throw new \RuntimeException(sprintf(
                    'Department code "%s" already exists in this establishment.',
                    $input->code
                ));
            }

            return Department::create([
                'establishment_id' => $input->establishment_id,
                'code' => $input->code,
                'name' => $input->name,
                'color' => $input->color,
                'is_operational' => $input->is_operational,
                'settings' => $input->settings,
            ]);
        });
    }
}
