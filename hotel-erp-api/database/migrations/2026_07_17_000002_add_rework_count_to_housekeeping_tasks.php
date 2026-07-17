<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module 15 — Housekeeping rework counter (Sprint 4.5).
 *
 * The CDC M15 parcours 1 step 5 says: "La gouvernante inspecte
 * la chambre et valide, **ou signale une anomalie à reprendre**."
 * Tracking how many times a task has been re-opened is a KPI for
 * the housekeeping team and helps surface chronic problems on
 * specific rooms.
 *
 * The column is added additively (default 0) — no data migration
 * needed for existing rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('housekeeping_tasks', function (Blueprint $table) {
            $table->unsignedSmallInteger('rework_count')
                ->default(0)
                ->after('inspection_notes');
        });
    }

    public function down(): void
    {
        Schema::table('housekeeping_tasks', function (Blueprint $table) {
            $table->dropColumn('rework_count');
        });
    }
};
