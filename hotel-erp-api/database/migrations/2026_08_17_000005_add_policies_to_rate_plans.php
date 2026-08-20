<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 16 — Outillage M1 (P1 étape 6 — annulation + garantie
 * obligatoires pour publier un tarif).
 *
 * Ajoute les contraintes FK manquantes sur `rate_plans` :
 *   - `cancellation_policy_id` → `cancellation_policies.id`
 *   - `guarantee_policy_id`     → `guarantee_policies.id`
 *
 * Les colonnes elles-mêmes existent déjà (posées `nullable`, sans FK,
 * par `2026_07_16_203000_create_promo_yield_guest_tables.php`) — cette
 * migration ne les recrée PAS (corrigé le 18 août 2026 : la version
 * initiale tentait de les ré-ajouter, ce qui faisait échouer toute
 * migration ultérieure avec `column already exists`).
 *
 * La contrainte NOT NULL est posée après le backfill par script de
 * données (cf. commande `php artisan rate-plans:backfill-required-policies`,
 * ajoutée en Vague 2). Tant que la migration de données n'est pas
 * faite, les colonnes restent `nullable` — la garde backend
 * (`PublishRatePlanAction`) refuse la publication d'un tarif sans les
 * deux FK.
 *
 * Référence : ADR-0044.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rate_plans', function (Blueprint $table) {
            $table->foreign('cancellation_policy_id')
                ->references('id')
                ->on('cancellation_policies')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreign('guarantee_policy_id')
                ->references('id')
                ->on('guarantee_policies')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->index(['establishment_id', 'cancellation_policy_id'], 'rate_plans_cancellation_idx');
            $table->index(['establishment_id', 'guarantee_policy_id'], 'rate_plans_guarantee_idx');
        });

        // Index partiel pour les tarifs publiés — accélère le resolver
        // "donne-moi tous les tarifs publiables d'un établissement".
        DB::statement(<<<'SQL'
            CREATE INDEX rate_plans_published_idx
            ON rate_plans (establishment_id)
            WHERE is_active = true
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS rate_plans_published_idx');

        Schema::table('rate_plans', function (Blueprint $table) {
            // Ne supprime QUE ce que cette migration a posé (FK + index) —
            // les colonnes appartiennent à 2026_07_16_203000_*, qui gère
            // leur propre dropColumn().
            $table->dropForeign(['cancellation_policy_id']);
            $table->dropForeign(['guarantee_policy_id']);
            $table->dropIndex('rate_plans_cancellation_idx');
            $table->dropIndex('rate_plans_guarantee_idx');
        });
    }
};
