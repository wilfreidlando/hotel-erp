<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Identity\Models;

use App\Domain\Identity\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    protected $model = Role::class;

    public function definition(): array
    {
        $name = fake()->unique()->jobTitle();

        return [
            'slug' => Str::slug($name) . '_' . Str::lower(Str::random(4)),
            'name' => $name,
            'description' => fake()->sentence(),
            'is_system' => false,
            'priority' => fake()->numberBetween(0, 100),
            'metadata' => null,
        ];
    }

    public function system(): static
    {
        return $this->state(fn () => ['is_system' => true]);
    }

    public function slug(string $slug): static
    {
        return $this->state(fn () => ['slug' => $slug, 'is_system' => true]);
    }
}
