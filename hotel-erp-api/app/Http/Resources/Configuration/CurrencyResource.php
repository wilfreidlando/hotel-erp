<?php

declare(strict_types=1);

namespace App\Http\Resources\Configuration;

use App\Domain\Configuration\Models\Currency;
use App\Http\Resources\ApiResource;

/**
 * @mixin Currency
 */
final class CurrencyResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Currency $this */
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'code' => $this->code,
            'name' => $this->name,
            'symbol' => $this->symbol,
            'decimal_places' => $this->decimal_places,
            'decimal_separator' => $this->decimal_separator,
            'thousands_separator' => $this->thousands_separator,
            'symbol_position' => $this->symbol_position,
            'exchange_rate_to_base' => $this->exchange_rate_to_base,
            'base_currency' => $this->base_currency,
            'is_base' => $this->is_base,
            'status' => $this->status,
            'settings' => $this->settings,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
