<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions;

use App\Domain\Configuration\Actions\Inputs\UpdateCurrencyInput;
use App\Domain\Configuration\Events\ConfigurationChanged;
use App\Domain\Configuration\Models\Currency;
use App\Domain\Support\BaseAction;

final class UpdateCurrencyAction extends BaseAction
{
    public function execute(Currency $currency, UpdateCurrencyInput $input): Currency
    {
        return $this->transaction(function () use ($currency, $input) {
            $data = array_filter([
                'name' => $input->name ?? $input->name_,
                'symbol' => $input->symbol,
                'decimal_places' => $input->decimal_places,
                'decimal_separator' => $input->decimal_separator,
                'thousands_separator' => $input->thousands_separator,
                'symbol_position' => $input->symbol_position,
                'exchange_rate_to_base' => $input->exchange_rate_to_base,
                'base_currency' => $input->base_currency,
                'is_base' => $input->is_base,
                'status' => $input->status,
                'settings' => $input->settings,
            ], fn ($v) => $v !== null);

            $currency->update($data);
            $currency->refresh();

            $this->emit(new ConfigurationChanged(
                entityType: Currency::class,
                entityId: $currency->id,
                action: 'updated',
                actorId: $input->actor_id,
                establishmentId: $currency->establishment_id,
            ));

            return $currency;
        });
    }
}
