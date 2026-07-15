<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module 3 — Room category change history.
 *
 * Vol.1 §Module 3 Règle de gestion:
 *   "Un changement de catégorie d'une chambre doit conserver
 *    l'historique des tarifs appliqués."
 *
 * One row per room-to-category change. Carries the rate that was
 * in effect at the time of the move (so historical reporting is
 * accurate even after rate changes).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_category_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('room_id');
            $table->uuid('establishment_id');
            $table->uuid('previous_category_id')->nullable();
            $table->uuid('new_category_id');
            $table->decimal('previous_base_rate', 12, 2)->nullable();
            $table->decimal('new_base_rate', 12, 2);
            $table->uuid('changed_by_user_id')->nullable();
            $table->string('reason', 256)->nullable();
            $table->timestamp('changed_at');
            $table->timestamps();

            $table->foreign('room_id')->references('id')->on('rooms')->cascadeOnDelete();
            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->foreign('new_category_id')->references('id')->on('room_categories')->restrictOnDelete();
            $table->index(['room_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_category_history');
    }
};
