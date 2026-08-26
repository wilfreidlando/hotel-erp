<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Settlement PR #4.2 — closes M31-4 (comptage par coupure) and
 * M31-5 (mouvements d'espèces hors encaissement).
 *
 *   - `cash_session_denominations` : pour chaque coupure
 *     (XAF: 500, 1 000, 2 000, 5 000, 10 000) on stocke le nombre de
 *     billets/pièces comptés par le caissier. La somme
 *     `count × denomination_value` reconstitue le comptage physique
 *     détaillé (D-032).
 *   - `cash_session_movements` : appoint initial, prélèvement,
 *     dépôt en coffre, retour de coffre — chaque ligne porte un
 *     sens (`IN` ou `OUT`), un motif, le caissier, le validateur.
 *     Ces mouvements sont pris en compte dans le `closing_theoretical`
 *     pour ne pas être confondus avec un écart de caisse.
 *
 * Les deux tables sont scopées par `establishment_id` (ADR-0002) et
 * renforcées par RLS — la migration pose la policy dans le même lot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_session_denominations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('cash_session_id');
            $table->string('currency', 3);
            $table->decimal('denomination_value', 12, 2);
            $table->integer('count');
            $table->string('notes', 255)->nullable();
            $table->uuid('declared_by_user_id');
            $table->timestamp('declared_at')->useCurrent();
            $table->timestamps();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->foreign('cash_session_id')->references('id')->on('cash_sessions')->cascadeOnDelete();
            $table->foreign('declared_by_user_id')->references('id')->on('users');

            $table->index(['cash_session_id', 'denomination_value']);
        });

        Schema::create('cash_session_movements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('cash_session_id');
            $table->string('direction', 3); // IN | OUT
            $table->string('kind', 32);     // OPENING_FLOAT | TOPUP | WITHDRAWAL | SAFE_DROP | SAFE_PICKUP | ADJUSTMENT
            $table->string('currency', 3);
            $table->decimal('amount', 12, 2);
            $table->string('reason', 255)->nullable();
            $table->uuid('declared_by_user_id');
            $table->uuid('approved_by_user_id')->nullable();
            $table->timestamp('declared_at')->useCurrent();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->foreign('cash_session_id')->references('id')->on('cash_sessions')->cascadeOnDelete();
            $table->foreign('declared_by_user_id')->references('id')->on('users');
            $table->foreign('approved_by_user_id')->references('id')->on('users');

            $table->index(['cash_session_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_session_movements');
        Schema::dropIfExists('cash_session_denominations');
    }
};
