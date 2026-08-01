<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\CreateCurrencyInput;
use App\Domain\Configuration\Events\ConfigurationChanged;
use App\Domain\Configuration\Models\Currency;
use App\Domain\Support\BaseAction;

final class CreateCurrencyAction extends BaseAction
{
    public function execute(CreateCurrencyInput $input): Currency
    {
        return $this->transaction(function () use ($input) {
            $currency = Currency::create([
                'establishment_id' => $input->establishment_id,
                'code' => $input->code,
                'name' => $input->name,
                'symbol' => $input->symbol,
                'decimal_places' => $input->decimal_places,
                'decimal_separator' => $input->decimal_separator,
                'thousands_separator' => $input->thousands_separator,
                'symbol_position' => $input->symbol_position,
                'exchange_rate_to_base' => $input->exchange_rate_to_base,
                'base_currency' => $input->base_currency,
                'is_base' => $input->is_base,
                'settings' => $input->settings,
                'status' => Currency::STATUS_ACTIVE,
            ]);

            $this->emit(new ConfigurationChanged(
                entityType: Currency::class,
                entityId: $currency->id,
                action: 'created',
                actorId: $input->actor_id,
                establishmentId: $input->establishment_id,
            ));

            return $currency;
        });
    }
}
