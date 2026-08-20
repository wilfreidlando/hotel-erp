<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier M2/M3 (19 août 2026) — M2-É4 — Ajout d'une colonne
 * `transition_kind` à `room_status_history` pour tracer la
 * classification d'une transition (habituelle / inhabituelle /
 * noop). Référence : `RoomStatusTransition::describe()`.
 *
 * Pas de CHECK constraint sur la valeur (string libre de 16 chars)
 * — la sémantique est définie au niveau applicatif (PHP). Le but
 * est l'analyse BI post-mortem, pas la validation runtime.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('room_status_history', function (Blueprint $table): void {
            $table->string('transition_kind', 16)->nullable()->after('reason');
            $table->index(['establishment_id', 'transition_kind'], 'rsh_transition_kind_idx');
        });
    }

    public function down(): void
    {
        Schema::table('room_status_history', function (Blueprint $table): void {
            $table->dropIndex('rsh_transition_kind_idx');
            $table->dropColumn('transition_kind');
        });
    }
};