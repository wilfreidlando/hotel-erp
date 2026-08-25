<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 28 — M8-É7 : `YieldRule`/`PromoCode` étaient inertes
 * (M8-É11), jamais réellement calculés — leurs colonnes monétaires
 * n'avaient donc jamais eu à porter une vraie précision. En les
 * branchant sur le moteur de calcul (`CalculateRateAction`,
 * `ApplyPromoCodeAction`), même échelle que `rate_plans.base_rate`/
 * `daily_rates.price` (numeric(12,4)) — cohérent avec le reste du
 * moteur, pas une valeur arbitraire.
 *
 * `yield_rules.condition_threshold` n'est PAS un montant (occupation
 * en %, jours, nuits) — non touché ici.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promo_codes', function (Blueprint $table): void {
            $table->decimal('discount_value', 12, 4)->change();
            $table->decimal('min_total', 12, 4)->nullable()->change();
        });

        Schema::table('promo_code_redemptions', function (Blueprint $table): void {
            $table->decimal('discount_amount', 12, 4)->change();
            $table->decimal('reservation_total_before', 12, 4)->change();
            $table->decimal('reservation_total_after', 12, 4)->change();
        });

        Schema::table('yield_rules', function (Blueprint $table): void {
            $table->decimal('adjustment_value', 12, 4)->change();
        });
    }

    public function down(): void
    {
        Schema::table('promo_codes', function (Blueprint $table): void {
            $table->decimal('discount_value', 12, 2)->change();
            $table->decimal('min_total', 12, 2)->nullable()->change();
        });

        Schema::table('promo_code_redemptions', function (Blueprint $table): void {
            $table->decimal('discount_amount', 12, 2)->change();
            $table->decimal('reservation_total_before', 12, 2)->change();
            $table->decimal('reservation_total_after', 12, 2)->change();
        });

        Schema::table('yield_rules', function (Blueprint $table): void {
            $table->decimal('adjustment_value', 12, 2)->change();
        });
    }
};
