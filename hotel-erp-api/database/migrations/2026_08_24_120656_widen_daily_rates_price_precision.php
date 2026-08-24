<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 28 — M8-É7 : `daily_rates.price` était resté `numeric(10,2)`,
 * contrairement à `rate_plans.base_rate` déjà élargi à `numeric(12,4)`
 * par une migration antérieure (2026_07_16_203000). Même précision pour
 * les deux tables du même moteur de calcul — voir `App\Domain\Rate\Models\DailyRate`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_rates', function (Blueprint $table): void {
            $table->decimal('price', 12, 4)->change();
        });
    }

    public function down(): void
    {
        Schema::table('daily_rates', function (Blueprint $table): void {
            $table->decimal('price', 10, 2)->change();
        });
    }
};
