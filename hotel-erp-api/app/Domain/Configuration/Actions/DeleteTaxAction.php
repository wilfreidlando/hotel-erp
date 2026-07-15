<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Models\Tax;
use App\Domain\Support\BaseAction;

final class DeleteTaxAction extends BaseAction
{
    public function execute(Tax $tax): void
    {
        $this->transaction(fn () => $tax->delete());
    }
}
