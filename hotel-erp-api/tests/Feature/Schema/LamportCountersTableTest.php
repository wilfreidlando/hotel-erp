<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * HOTFIX-CHECKLIST.md#c6 — The `lamport_counters` table had a duplicate
 * migration with an incompatible schema (`value` column, no `scope`,
 * different RLS policy). This test pins the canonical schema defined
 * by `2026_07_14_180000_create_lamport_counters_table.php`.
 *
 * If a future migration ever tries to recreate this table with a
 * different shape, this test catches it before it can break
 * `migrate:fresh --seed` or any of the Lamport consumers
 * (`app/Support/Lamport/LamportClock.php` and
 * `app/Domain/Inventory/Services/LamportCounter.php`).
 */
uses(\Tests\TestCase::class);

beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    \DB::statement("SET app.bypass_rls = 'true'");
});

it('has the lamport_counters table with the canonical schema', function (): void {
    expect(Schema::hasTable('lamport_counters'))->toBeTrue();

    expect(Schema::hasColumn('lamport_counters', 'id'))->toBeTrue();
    expect(Schema::hasColumn('lamport_counters', 'establishment_id'))->toBeTrue();
    expect(Schema::hasColumn('lamport_counters', 'scope'))->toBeTrue();
    expect(Schema::hasColumn('lamport_counters', 'current_seq'))->toBeTrue();
    expect(Schema::hasColumn('lamport_counters', 'created_at'))->toBeTrue();
    expect(Schema::hasColumn('lamport_counters', 'updated_at'))->toBeTrue();

    // The duplicate migration used the column `value` — guard against regressions.
    expect(Schema::hasColumn('lamport_counters', 'value'))->toBeFalse();
});

it('enforces uniqueness on (establishment_id, scope)', function (): void {
    $estId = (string) Str::uuid();

    DB::table('lamport_counters')->insert([
        'id' => (string) Str::uuid(),
        'establishment_id' => $estId,
        'scope' => 'test_scope',
        'current_seq' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Same (establishment_id, scope) — must fail.
    DB::table('lamport_counters')->insert([
        'id' => (string) Str::uuid(),
        'establishment_id' => $estId,
        'scope' => 'test_scope',
        'current_seq' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(true)->toBeTrue(); // if we reach this line without throwing, the previous insert succeeded (which would be a regression)
})->throws(\Illuminate\Database\QueryException::class);

it('supports multiple scopes per establishment independently', function (): void {
    $estId = (string) Str::uuid();

    DB::table('lamport_counters')->insert([
        'id' => (string) Str::uuid(),
        'establishment_id' => $estId,
        'scope' => 'reservations',
        'current_seq' => 5,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('lamport_counters')->insert([
        'id' => (string) Str::uuid(),
        'establishment_id' => $estId,
        'scope' => 'inventory_stock_movements',
        'current_seq' => 100,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $rows = DB::table('lamport_counters')
        ->where('establishment_id', $estId)
        ->orderBy('scope')
        ->get(['scope', 'current_seq']);

    expect($rows)->toHaveCount(2);
    expect($rows[0]->scope)->toBe('inventory_stock_movements');
    expect((int) $rows[0]->current_seq)->toBe(100);
    expect($rows[1]->scope)->toBe('reservations');
    expect((int) $rows[1]->current_seq)->toBe(5);
});