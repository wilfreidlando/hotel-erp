<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module 9 — M9-27 : « Une alerte bloquante est présentée avant toute
 * confirmation. La réservation d'un client en liste noire exige une
 * validation managériale explicite, tracée ».
 *
 * `CreateReservationAction` ne vérifiait jamais `Guest::isBlacklisted()`
 * avant de créer la réservation — la règle n'était appliquée nulle
 * part. `BlacklistedGuestException` existait déjà, prête à l'emploi,
 * mais n'était levée nulle part (M9-É13).
 *
 * Cette migration ajoute la trace de la dérogation, même patron que
 * le triplet `guarantee_waived_by_user_id` / `guarantee_waiver_reason`
 * / `guarantee_waived_at` posé par la migration 2026_08_22_000002
 * pour le cas symétrique (M9-13) : qui a dérogé, pourquoi, quand. Le
 * rôle autorisé (chef de réception ou directeur, cf.
 * `docs/01-metier/modules/M09-reservations.md §Rôles et
 * permissions` — « Confirmer malgré une liste noire ») est contrôlé
 * par `CreateReservationRequest::authorize()`, pas en base — cette
 * table ne fait que porter la trace.
 *
 * Pas de contrainte FK sur `blacklist_waived_by_user_id`, par
 * cohérence avec les colonnes utilisateur sœurs de la même table
 * (`created_by_user_id`, `guarantee_waived_by_user_id`, ...) qui n'en
 * portent pas non plus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->uuid('blacklist_waived_by_user_id')->nullable()->after('guarantee_waived_at');
            $table->string('blacklist_waiver_reason', 200)->nullable()->after('blacklist_waived_by_user_id');
            $table->timestamp('blacklist_waived_at')->nullable()->after('blacklist_waiver_reason');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropColumn([
                'blacklist_waived_by_user_id',
                'blacklist_waiver_reason',
                'blacklist_waived_at',
            ]);
        });
    }
};
