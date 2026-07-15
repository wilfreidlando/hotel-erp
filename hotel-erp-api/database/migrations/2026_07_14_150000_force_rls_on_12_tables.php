<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * B-1 (qa-tester audit): Add FORCE ROW LEVEL SECURITY to 12 tables that
 * previously had only ENABLE. Without FORCE, the table owner (= app_user
 * in prod) bypasses the policy. Symptom: works in dev (superuser) but
 * leaks between tenants in prod.
 *
 * Tables covered: rooms, room_status_history, rate_periods,
 * room_category_equipment, room_category_photos, document_templates,
 * email_templates, sms_templates, workflow_definitions, workflow_steps,
 * workflow_transitions, role_thresholds.
 *
 * Idempotent: FORCE on a table that already has FORCE is a no-op.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const TABLES = [
        'rooms',
        'room_status_history',
        'rate_periods',
        'room_category_equipment',
        'room_category_photos',
        'document_templates',
        'email_templates',
        'sms_templates',
        'workflow_definitions',
        'workflow_steps',
        'workflow_transitions',
        'role_thresholds',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} NO FORCE ROW LEVEL SECURITY");
        }
    }
};
