<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 28 — M8-É3/D-077 : aucun prix plancher n'existait. Une ligne
 * par (établissement, catégorie, plage tarifaire optionnelle) — une
 * plage `NULL` vaut pour toute l'année pour cette catégorie (D-077).
 *
 * Pas de RLS (2026_08_23_000001_disable_rls_all_tables — l'isolation
 * multi-tenant est désormais portée uniquement par la couche
 * applicative, `BelongsToTenant`/`ScopeToCurrentEstablishment`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rate_floor_prices', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('room_category_id');
            $table->uuid('rate_period_id')->nullable();
            $table->decimal('floor_price', 12, 4);
            $table->string('currency', 3);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('room_category_id')
                ->references('id')->on('room_categories')
                ->cascadeOnDelete();
            $table->foreign('rate_period_id')
                ->references('id')->on('rate_periods')
                ->cascadeOnDelete();

            // Un seul plancher par (catégorie, plage) — `rate_period_id`
            // NULL (toute l'année) inclus : Postgres traite NULL comme
            // distinct dans une contrainte unique, donc au plus une
            // ligne "toute l'année" et au plus une ligne par plage
            // explicite, jamais deux planchers concurrents pour la
            // même catégorie sur la même période.
            $table->unique(['establishment_id', 'room_category_id', 'rate_period_id']);
            $table->index(['establishment_id', 'room_category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rate_floor_prices');
    }
};
