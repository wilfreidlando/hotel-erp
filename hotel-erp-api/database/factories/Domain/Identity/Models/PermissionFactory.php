<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Identity\Models;

use App\Domain\Identity\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Permission>
 */
class PermissionFactory extends Factory
{
    protected $model = Permission::class;

    public function definition(): array
    {
        $verb = fake()->randomElement(['view', 'manage', 'create', 'update', 'delete']);
        $resource = fake()->randomElement(['users', 'roles', 'invitations', 'sessions', 'audit']);

        return [
            'slug' => $resource . '.' . $verb,
            'name' => ucfirst($verb) . ' ' . ucfirst($resource),
            'group' => $resource,
            'description' => fake()->sentence(),
            'is_system' => true,
        ];
    }
}
