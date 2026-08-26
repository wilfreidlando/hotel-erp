<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Folio\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Folio\Enums\FolioStatus;
use App\Domain\Folio\Models\Folio;
use Database\Factories\Domain\Guest\Models\GuestFactory;
use Database\Factories\Domain\Reservation\Models\ReservationFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Folio>
 */
class FolioFactory extends Factory
{
    protected $model = Folio::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'reservation_id' => ReservationFactory::new(),
            'guest_id' => GuestFactory::new(),
            'folio_type' => 'guest',
            'status' => FolioStatus::OPEN->value,
            'currency' => 'XAF',
            'balance_cents' => 0,
            'opened_at' => now(),
            'opened_by_user_id' => Str::uuid()->toString(),
        ];
    }
}
