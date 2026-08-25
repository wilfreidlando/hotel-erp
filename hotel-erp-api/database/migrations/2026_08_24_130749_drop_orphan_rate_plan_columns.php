<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 28 — Lot 3, D-078 : nettoie ce que la migration du 16
 * juillet 2026 avait posé sans jamais être raccordé ni documenté.
 *
 * Retiré (arbitrage D-078 — pas de fondation réelle) :
 *   - `rate_plans.booking_window_days` : redondant avec
 *     `min_advance_days`/`max_advance_days`, déjà posés par M8-4.
 *   - `rate_plans.channel_ids` : aucune entité Canal n'existe dans le
 *     dépôt tant que M10 (Distribution) n'est pas engagé.
 *   - `rate_plan_policies` (table pivot) : second mécanisme,
 *     entièrement inutilisé, pour la même chose que les colonnes
 *     `cancellation_policy_id`/`guarantee_policy_id` — et
 *     incompatible avec M8-2 (une politique de chaque nature par
 *     tarif, pas plusieurs).
 *
 * Gardé et raccordé dans ce même lot (M8-20/21/22, D-078) :
 * `status`, `is_public`, `is_sellable_on_ota`, `includes_breakfast`,
 * `description`, `cancellation_policy_id`, `guarantee_policy_id`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('rate_plan_policies');

        Schema::table('rate_plans', function (Blueprint $table): void {
            $table->dropColumn(['booking_window_days', 'channel_ids']);
        });
    }

    public function down(): void
    {
        Schema::table('rate_plans', function (Blueprint $table): void {
            $table->unsignedSmallInteger('booking_window_days')->nullable();
            $table->json('channel_ids')->nullable();
        });

        Schema::create('rate_plan_policies', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('rate_plan_id')->index();
            $table->uuid('policy_id')->index();
            $table->string('policy_kind', 24);
            $table->timestamps();
            $table->foreign('rate_plan_id')->references('id')->on('rate_plans')->cascadeOnDelete();
            $table->unique(['rate_plan_id', 'policy_id', 'policy_kind']);
        });
    }
};
