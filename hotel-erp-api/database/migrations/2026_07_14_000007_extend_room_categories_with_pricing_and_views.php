<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module 3 — Room Category extensions (Vol.1 §Module 3).
 *
 * Brings the room_categories table in line with what a 15-year
 * hotel manager expects on a category card:
 *
 *   - bed_type           : standard bed layout of the category
 *   - max_occupancy      : upper bound (adults + children)
 *   - max_adults         : strict cap on adults
 *   - max_children       : strict cap on children
 *   - extra_person_rate  : per extra adult beyond standard_capacity
 *   - child_rate         : per child (0..max_children)
 *   - view_types[]       : list of view types included in the category
 *   - available_rooms    : denormalised count (recomputed on room moves)
 *   - default_view       : primary view type for this category
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('room_categories', function (Blueprint $table) {
            $table->string('bed_type', 32)->default('double');      // king, queen, twin, double, sofa_bed
            $table->unsignedTinyInteger('max_occupancy')->default(2);
            $table->unsignedTinyInteger('max_adults')->default(2);
            $table->unsignedTinyInteger('max_children')->default(1);
            $table->decimal('extra_person_rate', 12, 2)->default(0);
            $table->decimal('child_rate', 12, 2)->default(0);
            $table->string('default_view', 32)->default('none');   // see Room\ViewType
            $table->jsonb('view_types')->nullable();
            $table->unsignedInteger('available_rooms')->default(0);
            $table->unsignedInteger('total_rooms')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('room_categories', function (Blueprint $table) {
            $table->dropColumn([
                'bed_type',
                'max_occupancy',
                'max_adults',
                'max_children',
                'extra_person_rate',
                'child_rate',
                'default_view',
                'view_types',
                'available_rooms',
                'total_rooms',
            ]);
        });
    }
};
