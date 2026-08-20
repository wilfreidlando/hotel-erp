<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 5, Lot 5 (ADR-0049) — même patron que les migrations
 * d'idempotence précédentes (folios, pos_sales, cash_sessions) : une
 * ouverture de ticket rejouée après coupure doit se reconnaître.
 * Maintenance est classe A (`docs/01-metier/modules/M16-maintenance.md`
 * §Comportement hors-ligne) — deux signalements distincts restent
 * deux faits (M16-4), cette colonne ne dédoublonne qu'un **rejeu**
 * de la même tentative, jamais deux déclarations réelles différentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_tickets', function (Blueprint $table): void {
            $table->string('idempotency_key', 64)->nullable()->after('id');
            $table->unique('idempotency_key');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_tickets', function (Blueprint $table): void {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn('idempotency_key');
        });
    }
};
