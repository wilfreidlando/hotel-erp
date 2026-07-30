<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Purchasing\Actions\Inputs\CreateSupplierInput;
use App\Domain\Purchasing\Exceptions\SupplierDuplicateException;
use App\Domain\Purchasing\Models\Supplier;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;

final class CreateSupplierAction extends BaseAction
{
    public function execute(CreateSupplierInput $input): Supplier
    {
        return $this->transaction(function () use ($input): Supplier {
            $existing = Supplier::query()
                ->where('establishment_id', $input->establishment_id)
                ->where('code', $input->code)
                ->withTrashed()
                ->first();
            if ($existing !== null) {
                throw new SupplierDuplicateException($input->code);
            }

            return Supplier::create([
                'id' => UuidV7::generate(),
                'establishment_id' => $input->establishment_id,
                'code' => $input->code,
                'name' => $input->name,
                'legal_name' => $input->legal_name,
                'tax_id' => $input->tax_id,
                'contact_name' => $input->contact_name,
                'email' => $input->email,
                'phone' => $input->phone,
                'address' => $input->address,
                'payment_terms_days' => $input->payment_terms_days,
                'currency' => $input->currency,
                'preferred_language' => $input->preferred_language,
                'is_active' => $input->is_active,
                'notes' => $input->notes,
            ]);
        });
    }
}
