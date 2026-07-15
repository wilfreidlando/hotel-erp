<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Configuration\Models;

use App\Domain\Configuration\Models\SmsTemplate;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsTemplate>
 */
class SmsTemplateFactory extends Factory
{
    protected $model = SmsTemplate::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'name' => fake()->randomElement([
                'SMS confirmation', 'Rappel check-in', 'Départ reminder',
            ]),
            'trigger' => fake()->randomElement([
                'reservation_created', 'check_in_reminder', 'checkout_notice',
            ]),
            'content' => 'Bonjour {{guest_name}}, confirmation de votre réservation. Arrivée: {{check_in}}. Merci!',
            'language' => fake()->randomElement(['en', 'fr']),
            'status' => SmsTemplate::STATUS_ACTIVE,
            'variables' => ['guest_name', 'check_in', 'check_out'],
            'conditions' => null,
            'is_default' => fake()->boolean(30),
        ];
    }
}
