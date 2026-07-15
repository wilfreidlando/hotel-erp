<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Configuration\Models;

use App\Domain\Configuration\Models\EmailTemplate;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailTemplate>
 */
class EmailTemplateFactory extends Factory
{
    protected $model = EmailTemplate::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'name' => fake()->randomElement([
                'Confirmation réservation', 'Rappel check-in', 'Départ demain',
                'Facture envoyée', 'Annulation confirmation',
            ]),
            'trigger' => fake()->randomElement([
                'reservation_created', 'check_in_reminder', 'checkout_notice',
                'invoice_sent', 'cancellation_confirmed',
            ]),
            'subject' => 'Confirmation de votre réservation',
            'body_text' => "Bonjour {{guest_name}},\n\nMerci pour votre réservation.\n\nArrivée: {{check_in}}\nDépart: {{check_out}}\n\nAu plaisir de vous accueillir.",
            'body_html' => '<h1>Bonjour {{guest_name}}</h1><p>Merci pour votre réservation.</p>',
            'language' => fake()->randomElement(['en', 'fr', 'es']),
            'from_name' => fake()->company(),
            'from_address' => fake()->companyEmail(),
            'reply_to' => fake()->companyEmail(),
            'status' => EmailTemplate::STATUS_ACTIVE,
            'variables' => ['guest_name', 'check_in', 'check_out', 'room_number'],
            'conditions' => null,
            'is_default' => fake()->boolean(30),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => EmailTemplate::STATUS_ARCHIVED]);
    }
}
