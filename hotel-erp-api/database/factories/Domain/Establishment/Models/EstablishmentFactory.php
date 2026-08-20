<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Establishment\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * Factory for {@see Establishment}.
 *
 * @extends Factory<Establishment>
 */
class EstablishmentFactory extends Factory
{
    protected $model = Establishment::class;

    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'name' => 'Hôtel '.fake()->company(),
            'legal_name' => fake()->company().' SAS',
            'tax_id' => fake()->numerify('##############'),
            'country_code' => fake()->randomElement(['FR', 'CM', 'DE', 'ES', 'US', 'BR']),
            'timezone' => 'UTC',
            'currency' => 'XAF',
            'star_rating' => fake()->numberBetween(2, 5),
            'category' => 'hotel',
            'status' => Establishment::STATUS_ACTIVE,
            'address' => [
                'street' => fake()->streetAddress(),
                'city' => fake()->city(),
                'postal_code' => fake()->postcode(),
                'country' => 'FR',
            ],
            'coordinates' => [
                'lat' => fake()->latitude(),
                'lng' => fake()->longitude(),
            ],
            'check_in_time' => '15:00',
            'check_out_time' => '11:00',
        ];
    }

    public function paused(): static
    {
        return $this->state(fn () => ['status' => Establishment::STATUS_PAUSED]);
    }

    /**
     * Ajoute un membre habilité (`director` — le rôle établissement le
     * plus large hors administration) via `afterCreating`. Réservé
     * aux tests qui ont besoin d'un utilisateur exploitable
     * immédiatement (`$establishment->members()->first()->user`) —
     * jamais la valeur par défaut de la factory, pour ne pas fausser
     * les tests qui comptent délibérément les membres d'un
     * établissement fraîchement créé (trouvé le 19 août 2026,
     * chantier 5 : trois fichiers de test présumaient à tort qu'un
     * membre existait toujours, jamais exécutés contre une vraie
     * base avant cette session).
     */
    public function withMember(EstablishmentRole $role = EstablishmentRole::DIRECTOR): static
    {
        return $this->afterCreating(function (Establishment $establishment) use ($role): void {
            $user = User::factory()->create();

            DB::table('user_establishment')->insert([
                'user_id' => $user->id,
                'establishment_id' => $establishment->id,
                'role' => $role->value,
                'active' => true,
                'joined_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $roleModel = Role::query()
                ->where('slug', $role->value)
                ->where('scope', RoleScope::ESTABLISHMENT->value)
                ->first();
            if ($roleModel !== null) {
                UserRole::create([
                    'user_id' => $user->id,
                    'role_id' => $roleModel->id,
                    'establishment_id' => $establishment->id,
                    'granted_at' => now(),
                ]);
            }
        });
    }
}
