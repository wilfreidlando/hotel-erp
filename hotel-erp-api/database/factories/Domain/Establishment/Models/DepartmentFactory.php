<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Establishment\Models;

use App\Domain\Establishment\Models\Department;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    public const CODES = [
        'RECEPTION', 'HOUSEKEEPING', 'MAINTENANCE', 'FN_B', 'COMPTABILITE',
        'RESERVATION', 'SECURITY', 'SPA', 'CONCIERGERIE',
    ];

    public function definition(): array
    {
        $code = fake()->randomElement(self::CODES);

        return [
            'establishment_id' => Establishment::factory(),
            'code' => $code,
            'name' => $this->labelFor($code),
            'color' => fake()->hexColor(),
            'is_operational' => true,
        ];
    }

    public function nonOperational(): static
    {
        return $this->state(fn () => ['is_operational' => false]);
    }

    public function withCode(string $code): static
    {
        return $this->state(fn () => [
            'code' => $code,
            'name' => $this->labelFor($code),
        ]);
    }

    private function labelFor(string $code): string
    {
        return match ($code) {
            'RECEPTION' => 'Réception',
            'HOUSEKEEPING' => 'Étage / Housekeeping',
            'MAINTENANCE' => 'Maintenance technique',
            'FN_B' => 'Restauration & Bar',
            'COMPTABILITE' => 'Comptabilité',
            'RESERVATION' => 'Réservations',
            'SECURITY' => 'Sécurité',
            'SPA' => 'Spa & Bien-être',
            'CONCIERGERIE' => 'Conciergerie',
            default => ucfirst(strtolower($code)),
        };
    }
}
