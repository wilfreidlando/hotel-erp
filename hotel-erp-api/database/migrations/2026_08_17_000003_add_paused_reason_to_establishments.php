<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 16 — Outillage M1 (M1-14 — mise en pause motivee).
 *
 * Ajoute la colonne `paused_reason` (texte obligatoire à la mise en
 * pause, persiste apres la reprise) et `paused_by` / `paused_at`
 * (traçabilite de qui a pause et quand).
 *
 * Conformité : P8 (rien ne disparaît), ET-29 (toute action sensible
 * est journalisée avec son auteur et son horodatage).
 *
 * Référence : ADR-0043 §3.1.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('establishments', function (Blueprint $table) {
            $table->text('paused_reason')->nullable()->after('reopen_at');
            $table->uuid('paused_by')->nullable()->after('paused_reason');
            $table->timestamp('paused_at')->nullable()->after('paused_by');

            $table->foreign('paused_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('establishments', function (Blueprint $table) {
            $table->dropForeign(['paused_by']);
            $table->dropColumn(['paused_reason', 'paused_by', 'paused_at']);
        });
    }
};
