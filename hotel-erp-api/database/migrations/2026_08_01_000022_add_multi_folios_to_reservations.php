<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint M3 — Multi-folios sur Reservation (DCD Vol.1 §Module 14).
 *
 * Permet plusieurs folios par réservation selon le payeur:
 *   - GUEST     : folio principal du client (par défaut)
 *   - CITY      : folio redirige vers un compte corporate (entreprise, OTA)
 *   - PERSONAL  : folio personnel (ex: extras payes par un accompagnant)
 *   - GROUP     : folio maitre pour les reservations de groupe (un par
 *                 payeur du groupe, le solde etant ensuite divise)
 *
 * Sprint B1 avait pose une contrainte UNIQUE(establishment_id,
 * reservation_id) qui empechait plusieurs folios. On la remplace par
 * une contrainte composite qui inclut folio_type.
 *
 * Le folio_type est par defaut 'GUEST' pour la retrocompatibilite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('folios', function (Blueprint $table): void {
            $table->dropUnique('folios_est_reservation_unique');
            $table->string('folio_type', 16)->default('GUEST')->after('reservation_id');
            $table->uuid('city_ledger_account_id')->nullable()->after('guest_id');
        });

        Schema::table('folios', function (Blueprint $table): void {
            $table->unique(
                ['establishment_id', 'reservation_id', 'folio_type'],
                'folios_est_res_type_unique',
            );
            $table->foreign('city_ledger_account_id')
                ->references('id')->on('city_ledger_accounts')
                ->nullOnDelete();
            $table->index(['folio_type']);
        });
    }

    public function down(): void
    {
        Schema::table('folios', function (Blueprint $table): void {
            $table->dropUnique('folios_est_res_type_unique');
            $table->dropForeign(['city_ledger_account_id']);
            $table->dropIndex(['folio_type']);
            $table->dropColumn(['folio_type', 'city_ledger_account_id']);
        });
        Schema::table('folios', function (Blueprint $table): void {
            $table->unique(['establishment_id', 'reservation_id'], 'folios_est_reservation_unique');
        });
    }
};
