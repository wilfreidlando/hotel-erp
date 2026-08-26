<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Pos\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Pos\Models\PosSale;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PosSale>
 */
class PosSaleFactory extends Factory
{
    protected $model = PosSale::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'number' => 'R-'.now()->format('Ymd').'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
            'channel' => 'DIRECT',
            'status' => 'open',
            'covers' => 1,
            'server_user_id' => Str::uuid()->toString(),
            'subtotal' => 0,
            'tax_total' => 0,
            'total' => 0,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'gratuity_amount' => 0,
            'tip_amount' => 0,
            'balance' => 0,
            'rounding_adjustment_cents' => 0,
            'currency' => 'XAF',
            'opened_at' => now(),
        ];
    }
}
