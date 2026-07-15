<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Models\Currency;
use App\Domain\Support\BaseAction;

final class DeleteCurrencyAction extends BaseAction
{
    public function execute(Currency $currency): void
    {
        $this->transaction(fn () => $currency->delete());
    }
}
