<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D-102a (29 août 2026) — Bug B4.
 *
 * `EarlyLatePolicy::computeEarlyCheckinFeeCents()` lit
 * `late_checkout_fee_percent` comme **fallback** pour le calcul du
 * fee d'arrivée anticipée — un copier-coller du calcul symétrique
 * `computeLateCheckoutFeeCents()` qui n'a jamais été corrigé. La
 * colonne visée (`early_checkin_fee_percent`) n'existait pas, donc
 * le fallback était toujours `0` et le calcul d'arrhes anticipées
 * n'aboutissait jamais.
 *
 * La migration ajoute la colonne manquante. La correction du calcul
 * (`EarlyLatePolicy.php`) bascule le fallback sur la bonne colonne.
 *
 * Null = le fee se calcule uniquement à l'heure (mode existant
 * `early_checkin_fee`), comportement inchangé pour les établissements
 * qui n'utilisent pas ce mode.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('early_late_policies', function (Blueprint $table) {
            $table->decimal('early_checkin_fee_percent', 5, 2)->nullable()->after('early_checkin_fee');
        });
    }

    public function down(): void
    {
        Schema::table('early_late_policies', function (Blueprint $table) {
            $table->dropColumn('early_checkin_fee_percent');
        });
    }
};