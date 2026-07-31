<?php

declare(strict_types=1);

namespace Tests\Feature\Schema;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * HOTFIX-CHECKLIST.md#c6 — The `lamport_counters` table had a duplicate
 * migration with an incompatible schema (`value` column, no `scope`,
 * different RLS policy). This test pins the canonical schema defined
 * by `2026_07_14_180000_create_lamport_counters_table.php`.
 */
final class LamportCountersTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh');
        DB::statement("SET app.bypass_rls = 'true'");
    }

    public function test_has_the_lamport_counters_table_with_the_canonical_schema(): void
    {
        $this->assertTrue(Schema::hasTable('lamport_counters'));

        $this->assertTrue(Schema::hasColumn('lamport_counters', 'id'));
        $this->assertTrue(Schema::hasColumn('lamport_counters', 'establishment_id'));
        $this->assertTrue(Schema::hasColumn('lamport_counters', 'scope'));
        $this->assertTrue(Schema::hasColumn('lamport_counters', 'current_seq'));
        $this->assertTrue(Schema::hasColumn('lamport_counters', 'created_at'));
        $this->assertTrue(Schema::hasColumn('lamport_counters', 'updated_at'));

        // The duplicate migration used the column `value` — guard against regressions.
        $this->assertFalse(Schema::hasColumn('lamport_counters', 'value'));
    }

    public function test_supports_multiple_scopes_per_establishment_independently(): void
    {
        // FK to establishments — create a real one (and the group it belongs to).
        $groupId = (string) Str::uuid();
        DB::table('groups')->insert([
            'id' => $groupId,
            'name' => 'Test Group',
            'country_code' => 'FR',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $estId = (string) Str::uuid();
        DB::table('establishments')->insert([
            'id' => $estId,
            'group_id' => $groupId,
            'name' => 'Test Hotel',
            'country_code' => 'FR',
            'timezone' => 'Europe/Paris',
            'currency' => 'EUR',
            'check_in_time' => '15:00',
            'check_out_time' => '11:00',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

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

        $this->assertCount(2, $rows);
        $this->assertSame('inventory_stock_movements', $rows[0]->scope);
        $this->assertSame(100, (int) $rows[0]->current_seq);
        $this->assertSame('reservations', $rows[1]->scope);
        $this->assertSame(5, (int) $rows[1]->current_seq);
    }
}