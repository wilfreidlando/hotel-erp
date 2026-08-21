<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module 9 — M9-13 : « Aucune chambre n'est remise sans garantie
 * valide, sauf dérogation managériale tracée ».
 *
 * `CheckInOutController::checkIn()` ne vérifiait jamais
 * `Reservation::isGuaranteed()` avant d'ouvrir le folio et de faire
 * passer la chambre en `OCCUPIED_CLEAN` — la règle n'était appliquée
 * nulle part. `GuaranteeRequiredException` existait déjà, prête à
 * l'emploi, mais n'était levée nulle part.
 *
 * Cette migration ajoute la trace de la dérogation, symétrique au
 * triplet `guarantee_type` / `guarantee_reference` /
 * `guarantee_taken_at` déjà présent sur la table (migration
 * 2026_07_15_210000) : qui a dérogé, pourquoi, quand. Le rôle
 * autorisé (chef de réception ou directeur, cf.
 * `docs/01-metier/modules/M09-reservations.md §Rôles et
 * permissions`) est contrôlé par `CheckInRequest::authorize()`, pas
 * en base — cette table ne fait que porter la trace.
 *
 * Pas de contrainte FK sur `guarantee_waived_by_user_id`, par
 * cohérence avec les colonnes utilisateur sœurs de la même table
 * (`created_by_user_id`, `confirmed_by_user_id`,
 * `cancelled_by_user_id`) qui n'en portent pas non plus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->uuid('guarantee_waived_by_user_id')->nullable()->after('guarantee_taken_at');
            $table->string('guarantee_waiver_reason', 200)->nullable()->after('guarantee_waived_by_user_id');
            $table->timestamp('guarantee_waived_at')->nullable()->after('guarantee_waiver_reason');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropColumn([
                'guarantee_waived_by_user_id',
                'guarantee_waiver_reason',
                'guarantee_waived_at',
            ]);
        });
    }
};
