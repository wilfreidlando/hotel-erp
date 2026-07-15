<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Establishment\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Terminal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Terminal>
 */
class TerminalFactory extends Factory
{
    protected $model = Terminal::class;

    public function definition(): array
    {
        $type = fake()->randomElement([
            Terminal::TYPE_RECEPTION,
            Terminal::TYPE_RESTAURANT_POS,
            Terminal::TYPE_BAR_POS,
            Terminal::TYPE_HOUSEKEEPING,
            Terminal::TYPE_MAINTENANCE,
            Terminal::TYPE_CAISSE,
            Terminal::TYPE_KIOSK,
            Terminal::TYPE_MANAGEMENT,
        ]);

        return [
            'establishment_id' => Establishment::factory(),
            'department_id' => null,
            'name' => $this->labelFor($type) . ' #' . fake()->numberBetween(1, 99),
            'type' => $type,
            'device_id' => strtoupper(fake()->unique()->bothify('DEV-####-????')),
            'platform' => fake()->randomElement(['ios', 'android', 'windows', 'web']),
            'app_version' => '1.' . fake()->numberBetween(0, 9) . '.' . fake()->numberBetween(0, 20),
            'status' => Terminal::STATUS_ACTIVE,
            'revoked_at' => null,
            'revoked_by' => null,
            'revocation_reason' => null,
            'last_seen_at' => now()->subMinutes(fake()->numberBetween(0, 1440)),
            'last_seen_ip' => fake()->ipv4(),
            'sanctum_token_id' => null,
            'capabilities' => $this->capabilitiesFor($type),
        ];
    }

    public function revoked(?string $reason = null): static
    {
        return $this->state(fn () => [
            'status' => Terminal::STATUS_REVOKED,
            'revoked_at' => now(),
            'revocation_reason' => $reason ?? 'manual revocation',
        ]);
    }

    public function lost(): static
    {
        return $this->state(fn () => [
            'status' => Terminal::STATUS_LOST,
            'revoked_at' => now(),
            'revocation_reason' => 'device lost',
        ]);
    }

    public function decommissioned(): static
    {
        return $this->state(fn () => [
            'status' => Terminal::STATUS_DECOMMISSIONED,
            'revoked_at' => now(),
            'revocation_reason' => 'end of life',
        ]);
    }

    public function ofType(string $type): static
    {
        return $this->state(fn () => [
            'type' => $type,
            'name' => $this->labelFor($type) . ' #' . fake()->numberBetween(1, 99),
            'capabilities' => $this->capabilitiesFor($type),
        ]);
    }

    private function labelFor(string $type): string
    {
        return match ($type) {
            Terminal::TYPE_RECEPTION => 'Reception Desk',
            Terminal::TYPE_RESTAURANT_POS => 'Restaurant POS',
            Terminal::TYPE_BAR_POS => 'Bar POS',
            Terminal::TYPE_HOUSEKEEPING => 'Housekeeping Tablet',
            Terminal::TYPE_MAINTENANCE => 'Maintenance Tablet',
            Terminal::TYPE_CAISSE => 'Caisse',
            Terminal::TYPE_KIOSK => 'Self-service Kiosk',
            Terminal::TYPE_MANAGEMENT => 'Management Console',
            default => 'Terminal',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function capabilitiesFor(string $type): array
    {
        return match ($type) {
            Terminal::TYPE_RECEPTION => [
                'check_in' => true, 'check_out' => true,
                'reservation_create' => true, 'folio_view' => true,
                'payment_cash' => true, 'payment_card' => true,
            ],
            Terminal::TYPE_RESTAURANT_POS, Terminal::TYPE_BAR_POS => [
                'order_create' => true, 'order_modify' => true,
                'payment_cash' => true, 'payment_card' => true,
                'discount_apply' => true, 'void' => true,
            ],
            Terminal::TYPE_CAISSE => [
                'payment_cash' => true, 'payment_card' => true,
                'cash_drawer_open' => true, 'closing' => true,
            ],
            Terminal::TYPE_HOUSEKEEPING => [
                'room_status_update' => true, 'maintenance_ticket_create' => true,
                'lost_found' => true,
            ],
            Terminal::TYPE_MAINTENANCE => [
                'ticket_view' => true, 'ticket_update' => true, 'ticket_close' => true,
            ],
            default => ['basic' => true],
        };
    }
}
