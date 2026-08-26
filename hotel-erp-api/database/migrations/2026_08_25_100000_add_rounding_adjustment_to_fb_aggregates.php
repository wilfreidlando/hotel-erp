<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier Settlement (PR #1.2 — ADR-0062 + D-032) — étend le support
 * de l'arrondi explicite (rounding_adjustment_cents) aux agrégats
 * d'exploitation F&B. La migration `2026_08_23_000005_add_currency_rounding_support.php`
 * a posé la colonne sur `invoices` uniquement — le POS, le Room Service
 * et le Minibar encaissent **avant** que la facture n'existe, et c'est
 * là que la ligne d'arrondi doit porter pour que la somme des paiements
 * = total du Sale / Order / Consumption.
 *
 * Pourquoi `cents` (integer) plutôt qu'un decimal : l'arrondi est
 * **toujours** un multiple de `rounding_increment` (25 en XAF) — un
 * entier en cents évite toute dérive d'arrondi Postgres sur des
 * colonnes decimal(12,2) et simplifie la réconciliation
 * `payment.amount = sale.total + sale.rounding_adjustment_cents`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_sales', function (Blueprint $table): void {
            $table->bigInteger('rounding_adjustment_cents')->default(0)->after('balance');
        });

        Schema::table('service_orders', function (Blueprint $table): void {
            $table->bigInteger('rounding_adjustment_cents')->default(0)->after('balance');
        });

        Schema::table('minibar_consumptions', function (Blueprint $table): void {
            $table->bigInteger('rounding_adjustment_cents')->default(0)->after('balance');
        });

        Schema::table('cash_sessions', function (Blueprint $table): void {
            $table->bigInteger('rounding_adjustment_cents')->default(0)->after('discrepancy');
        });
    }

    public function down(): void
    {
        Schema::table('cash_sessions', function (Blueprint $table): void {
            $table->dropColumn('rounding_adjustment_cents');
        });

        Schema::table('minibar_consumptions', function (Blueprint $table): void {
            $table->dropColumn('rounding_adjustment_cents');
        });

        Schema::table('service_orders', function (Blueprint $table): void {
            $table->dropColumn('rounding_adjustment_cents');
        });

        Schema::table('pos_sales', function (Blueprint $table): void {
            $table->dropColumn('rounding_adjustment_cents');
        });
    }
};
