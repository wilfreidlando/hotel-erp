<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Configuration\Models\SupportedLanguage;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportedLanguage>
 */
class SupportedLanguageFactory extends Factory
{
    protected $model = SupportedLanguage::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'code' => 'en',
            'name' => 'English',
            'is_default' => false,
            'is_active' => true,
            'display_order' => 2,
        ];
    }

    public function french(): static
    {
        return $this->state(fn () => [
            'code' => 'fr',
            'name' => 'Français',
            'is_default' => true,
            'display_order' => 1,
        ]);
    }
}
