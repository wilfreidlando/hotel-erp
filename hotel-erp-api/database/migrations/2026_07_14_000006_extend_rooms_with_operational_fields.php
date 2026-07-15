<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module 2 — Room Management extension (Vol.1 §Module 2).
 *
 * Adds the operational fields that a 15-year hotel manager
 * expects on a room card:
 *
 *   - accessibility flags (PMR compliance, hearing-impaired, …)
 *   - smoking policy (smoking / non-smoking / designated)
 *   - view type (sea, garden, pool, city, none, …)
 *   - connecting room (adjoining door — used for families)
 *   - bed configuration (e.g. 1 king + 1 sofa bed)
 *   - floor plan coordinates (x, y on the building/floor grid —
 *     for the cartographie / Room Rack clickable plan)
 *   - housekeeping tracking (last cleaned, standard time)
 *   - vip-only flag (room reserved for premium guests)
 *   - maintenance_ticket_count (denormalised counter, recomputed
 *     by the Maintenance module)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            // Accessibility (Vol.1 "Filtres d'accessibilité PMR")
            $table->boolean('is_pmr_accessible')->default(false);  // Personne à Mobilité Réduite
            $table->boolean('is_hearing_impaired_friendly')->default(false);
            $table->boolean('is_visual_impaired_friendly')->default(false);
            $table->jsonb('accessibility_notes')->nullable();

            // Smoking policy
            $table->string('smoking_policy', 16)->default('non_smoking');  // non_smoking | smoking | designated

            // View type
            $table->string('view_type', 32)->default('none');  // none | sea | garden | pool | city | mountain | courtyard

            // Connecting room (Vol.1 "Organisation physique : …")
            $table->uuid('connecting_room_id')->nullable();
            $table->foreign('connecting_room_id')
                ->references('id')->on('rooms')
                ->nullOnDelete();

            // Bed configuration (JSONB: [{type: "king", count: 1}, {type: "sofa_bed", count: 1}])
            $table->jsonb('bed_configuration')->nullable();

            // Floor plan coordinates (Vol.1 "Cartographie interactive")
            // (0,0) is top-left of the building/floor plan.
            $table->unsignedInteger('floor_plan_x')->nullable();
            $table->unsignedInteger('floor_plan_y')->nullable();
            $table->string('floor_plan_rotation', 8)->default('0deg');  // 0deg | 90deg | 180deg | 270deg

            // Housekeeping tracking (Vol.1 "Module 15 — Housekeeping")
            $table->timestamp('last_housekeeping_at')->nullable();
            $table->unsignedInteger('housekeeping_minutes_required')->default(25);

            // VIP / premium guest flag
            $table->boolean('vip_only')->default(false);

            // Maintenance ticket counter (denormalised)
            $table->unsignedInteger('open_maintenance_tickets')->default(0);

            // Revenue tracking (Vol.1 "Historique complet … revenus générés")
            $table->decimal('lifetime_revenue', 14, 2)->default(0);

            // Maintenance return estimate (Vol.1 "date de retour prévisionnelle")
            $table->timestamp('expected_return_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropForeign(['connecting_room_id']);
            $table->dropColumn([
                'is_pmr_accessible',
                'is_hearing_impaired_friendly',
                'is_visual_impaired_friendly',
                'accessibility_notes',
                'smoking_policy',
                'view_type',
                'connecting_room_id',
                'bed_configuration',
                'floor_plan_x',
                'floor_plan_y',
                'floor_plan_rotation',
                'last_housekeeping_at',
                'housekeeping_minutes_required',
                'vip_only',
                'open_maintenance_tickets',
                'lifetime_revenue',
                'expected_return_at',
            ]);
        });
    }
};
