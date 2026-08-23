<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 14 — ferme M12-É1/X11 : `city_ledger_accounts.partner_id`
 * existe depuis la création de la table (`2026_07_16_201000`) sans
 * clé étrangère, faute de table `partners` à référencer. Posée ici,
 * maintenant qu'elle existe.
 *
 * `reservations.partner_id` (M12-4) : « les réservations rattachées à
 * un partenaire appliquent automatiquement les conditions du contrat »
 * — nullable, la quasi-totalité des réservations restent des séjours
 * individuels sans partenaire.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('city_ledger_accounts', function (Blueprint $table): void {
            $table->foreign('partner_id')
                ->references('id')->on('partners')
                ->restrictOnDelete();
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->uuid('partner_id')->nullable()->after('guest_id');
            $table->foreign('partner_id')
                ->references('id')->on('partners')
                ->nullOnDelete();
            $table->index('partner_id');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropForeign(['partner_id']);
            $table->dropColumn('partner_id');
        });

        Schema::table('city_ledger_accounts', function (Blueprint $table): void {
            $table->dropForeign(['partner_id']);
        });
    }
};
