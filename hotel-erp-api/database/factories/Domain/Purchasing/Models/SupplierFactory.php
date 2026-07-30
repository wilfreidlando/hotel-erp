<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Purchasing\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Purchasing\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => strtoupper(fake()->bothify('SUP-####')),
            'name' => fake()->company(),
            'legal_name' => fake()->company() . ' SAS',
            'tax_id' => fake()->numerify('##############'),
            'contact_name' => fake()->name(),
            'email' => fake()->companyEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => [
                'street' => fake()->streetAddress(),
                'city' => fake()->city(),
                'postal_code' => fake()->postcode(),
                'country' => 'FR',
            ],
            'payment_terms_days' => 30,
            'currency' => 'EUR',
            'preferred_language' => 'fr',
            'is_active' => true,
        ];
    }
}
