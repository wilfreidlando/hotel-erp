<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module 3 — Upgrade rules between room categories.
 *
 * Vol.1 §Module 3:
 *   "Règles de sur-classification (upgrade) et de rétrogradation
 *    entre catégories"
 *   "Lorsqu'une catégorie est complète, le moteur de réservation
 *    propose automatiquement un upgrade si disponible."
 *
 * One row per (from_category, to_category) pair. The platform
 * uses these to:
 *   - compute the surcharge when a customer is upsold at
 *     check-in (reception)
 *   - auto-propose a higher category in the booking engine
 *     when the requested category is full
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_upgrade_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('from_category_id');
            $table->uuid('to_category_id');
            $table->string('surcharge_type', 16)->default('fixed');  // fixed | percent | per_night
            $table->decimal('surcharge_value', 12, 2)->default(0);
            $table->boolean('auto_propose')->default(true);
            $table->unsignedInteger('priority')->default(0);  // higher = proposed first
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->foreign('from_category_id')->references('id')->on('room_categories')->cascadeOnDelete();
            $table->foreign('to_category_id')->references('id')->on('room_categories')->cascadeOnDelete();
            $table->unique(['from_category_id', 'to_category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_upgrade_rules');
    }
};
