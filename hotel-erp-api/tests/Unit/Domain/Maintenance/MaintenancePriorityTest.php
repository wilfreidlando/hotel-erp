<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Maintenance;

use App\Domain\Maintenance\Models\MaintenancePriority;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Verifies the {@see MaintenancePriority} enum and its SLA contract.
 *
 * Module 16 SLA rule:
 *   URGENT  → 1h   (must be picked up almost immediately)
 *   HIGH    → 4h   (same business day)
 *   NORMAL  → 24h  (next day)
 *   LOW     → 72h  (next scheduled visit)
 *
 * The SLA hours are the single source of truth for what the
 * scheduler / dashboard / notification system will show. If a value
 * changes here, every dependent screen changes too.
 */
final class MaintenancePriorityTest extends TestCase
{
    #[Test]
    public function sla_hours_match_documented_contract(): void
    {
        $this->assertSame(1, MaintenancePriority::URGENT->slaHours());
        $this->assertSame(4, MaintenancePriority::HIGH->slaHours());
        $this->assertSame(24, MaintenancePriority::NORMAL->slaHours());
        $this->assertSame(72, MaintenancePriority::LOW->slaHours());
    }

    #[Test]
    public function sla_hours_are_positive_for_every_priority(): void
    {
        foreach (MaintenancePriority::cases() as $priority) {
            $hours = $priority->slaHours();
            $this->assertIsInt($hours);
            $this->assertGreaterThan(0, $hours, "{$priority->value} must have a positive SLA.");
        }
    }

    #[Test]
    public function sla_ordering_strictly_decreases_with_priority(): void
    {
        // URGENT (1h) < HIGH (4h) < NORMAL (24h) < LOW (72h).
        $ordered = [
            MaintenancePriority::URGENT,
            MaintenancePriority::HIGH,
            MaintenancePriority::NORMAL,
            MaintenancePriority::LOW,
        ];

        $previousHours = 0;
        foreach ($ordered as $priority) {
            $hours = $priority->slaHours();
            $this->assertGreaterThan(
                $previousHours,
                $hours,
                "SLA hours must increase as priority becomes less urgent.",
            );
            $previousHours = $hours;
        }
    }

    #[Test]
    public function labels_are_non_empty_strings(): void
    {
        foreach (MaintenancePriority::cases() as $priority) {
            $label = $priority->label();
            $this->assertIsString($label);
            $this->assertNotSame('', $label, "{$priority->value} must have a non-empty label.");
        }
    }

    #[Test]
    public function try_from_accepts_documented_string_values(): void
    {
        $this->assertSame(MaintenancePriority::URGENT, MaintenancePriority::tryFrom('URGENT'));
        $this->assertSame(MaintenancePriority::HIGH, MaintenancePriority::tryFrom('HIGH'));
        $this->assertSame(MaintenancePriority::NORMAL, MaintenancePriority::tryFrom('NORMAL'));
        $this->assertSame(MaintenancePriority::LOW, MaintenancePriority::tryFrom('LOW'));
        $this->assertNull(MaintenancePriority::tryFrom('CRITICAL'));
        $this->assertNull(MaintenancePriority::tryFrom('urgent')); // case-sensitive
    }
}
