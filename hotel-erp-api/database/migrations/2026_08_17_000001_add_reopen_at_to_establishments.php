<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 16 — Outillage M1 (M1-15 — réouverture automatique).
 *
 * Ajoute la colonne `reopen_at` (timestamp nullable) à la table
 * `establishments`. Une commande planifiée quotidienne réouvre les
 * établissements `paused` dont `reopen_at <= today`.
 *
 * Le motif de mise en pause est porté par une autre migration
 * (add_paused_reason_to_establishments) pour ne pas coupler deux
 * évolutions de cycle de vie dans la même migration.
 *
 * Référence : ADR-0043 §3.1, processus P1 niveau Établissement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('establishments', function (Blueprint $table) {
            $table->timestamp('reopen_at')->nullable()->after('rejection_reason');
            $table->index(['status', 'reopen_at'], 'establishments_reopen_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('establishments', function (Blueprint $table) {
            $table->dropIndex('establishments_reopen_at_idx');
            $table->dropColumn('reopen_at');
        });
    }
};
