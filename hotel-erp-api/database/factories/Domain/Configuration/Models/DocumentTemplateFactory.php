<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Configuration\Models;

use App\Domain\Configuration\Models\DocumentTemplate;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentTemplate>
 */
class DocumentTemplateFactory extends Factory
{
    protected $model = DocumentTemplate::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'name' => fake()->randomElement(['Facture standard', 'Reçu', 'Contrat', 'Fiche police', 'Annulation']) . ' ' . fake()->numerify('#'),
            'type' => fake()->randomElement(['invoice', 'receipt', 'contract', 'police_form', 'cancellation']),
            'language' => fake()->randomElement(['en', 'fr', 'es', 'pt']),
            'content' => '<h1>Document</h1><p>Dear {{guest_name}},</p><p>Amount: {{amount}} {{currency}}</p>',
            'format' => DocumentTemplate::FORMAT_HTML,
            'is_default' => fake()->boolean(30),
            'status' => DocumentTemplate::STATUS_ACTIVE,
            'variables' => ['guest_name', 'amount', 'currency', 'check_in', 'check_out'],
        ];
    }

    public function invoice(): static
    {
        return $this->state(fn () => [
            'name' => 'Facture',
            'type' => 'invoice',
            'language' => 'fr',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => DocumentTemplate::STATUS_ARCHIVED]);
    }
}
