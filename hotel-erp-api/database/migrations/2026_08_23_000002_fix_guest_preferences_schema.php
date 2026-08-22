<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 24 — M24-É11 (colonne `key` inexistante, `establishment_id`
 * nullable) + M24-É10 (isolation) sur `guest_preferences`.
 *
 * `RecordGuestPreferenceAction` et `GuestPreferenceAndLoyaltyController`
 * interrogent une colonne `key` qui n'a jamais existé dans aucune des
 * trois migrations touchant cette table — l'endpoint
 * `.../guests/{id}/preferences` est cassé à 100% avant cette migration.
 *
 * `establishment_id` existe depuis la création de la table (migration
 * 2026_07_16_203000) mais est resté nullable, sans FK — la policy RLS
 * `tenant_isolation_guest_preferences` (migration 2026_08_09_000001)
 * passe donc par un EXISTS sur `guests` plutôt qu'un contrôle direct.
 * Cette migration rend la colonne fiable et bascule la policy sur un
 * contrôle direct, cohérent avec `guests.establishment_id` (migration
 * 2026_08_09_000001) et avec le trait applicatif `BelongsToTenant`
 * ajouté sur `GuestPreference` dans le même lot.
 *
 * Découvert en écrivant les tests de ce chantier : le modèle
 * `GuestPreference` déclare `use SoftDeletes;` depuis toujours, mais
 * la table n'a jamais eu de colonne `deleted_at` — toute requête
 * échouait donc en SQL dès qu'on l'exerçait réellement (masqué
 * jusqu'ici par la colonne `key` manquante, qui plantait avant même
 * d'atteindre ce problème). Même défaut de cohérence schéma/modèle
 * que `key`, corrigé dans le même lot.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ─── 1. Colonne `key` + `deleted_at` (SoftDeletes du modèle,
        // jamais supportée en base) ─────────────────────────────────
        Schema::table('guest_preferences', function (Blueprint $table): void {
            $table->string('key', 128)->nullable()->after('category');
            $table->softDeletes();
        });

        // Backfill défensif : la table est vide en pratique (l'action
        // qui l'écrit plante depuis toujours faute de cette colonne),
        // mais on ne suppose rien — toute ligne résiduelle garde une
        // valeur exploitable plutôt qu'un NULL brut.
        DB::statement("UPDATE guest_preferences SET key = category WHERE key IS NULL");

        Schema::table('guest_preferences', function (Blueprint $table): void {
            $table->string('key', 128)->nullable(false)->change();
        });

        // ─── 2. `establishment_id` fiable : backfill + NOT NULL + FK ──
        DB::statement(
            'UPDATE guest_preferences gp
             SET establishment_id = g.establishment_id
             FROM guests g
             WHERE g.id = gp.guest_id AND gp.establishment_id IS NULL'
        );

        // Lignes orphelines (guest_id ne résolvant à aucun établissement
        // traçable) : même posture que le chantier 1 sur `guests`
        // (2026_08_09_000001) — le produit n'est pas en production, on
        // part d'une base propre plutôt que d'arbitrer une valeur par
        // défaut sur une donnée client.
        DB::statement('DELETE FROM guest_preferences WHERE establishment_id IS NULL');

        Schema::table('guest_preferences', function (Blueprint $table): void {
            $table->uuid('establishment_id')->nullable(false)->change();
            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
        });

        // Idempotence réelle du triplet revendiqué par le docblock de
        // RecordGuestPreferenceAction (jusqu'ici un simple
        // check-then-write applicatif, sans garde en base). Index
        // partiel (pas une contrainte unique() classique) car le
        // modèle est SoftDeletes : une ligne supprimée ne doit pas
        // bloquer la ré-création de la même préférence.
        DB::statement(
            'CREATE UNIQUE INDEX guest_preferences_guest_category_key_unique
             ON guest_preferences (guest_id, category, key)
             WHERE deleted_at IS NULL'
        );

        // ─── 3. RLS : contrôle direct plutôt que via `guests` ─────────
        DB::statement('DROP POLICY IF EXISTS tenant_isolation_guest_preferences ON guest_preferences');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation_guest_preferences ON guest_preferences
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
            WITH CHECK (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation_guest_preferences ON guest_preferences');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation_guest_preferences ON guest_preferences
            USING (
                EXISTS (
                    SELECT 1 FROM guests g
                    WHERE g.id = guest_preferences.guest_id
                      AND g.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                )
                OR current_setting('app.bypass_rls', true) = 'true'
            )
            WITH CHECK (
                EXISTS (
                    SELECT 1 FROM guests g
                    WHERE g.id = guest_preferences.guest_id
                      AND g.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                )
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);

        DB::statement('DROP INDEX IF EXISTS guest_preferences_guest_category_key_unique');

        Schema::table('guest_preferences', function (Blueprint $table): void {
            $table->dropForeign(['establishment_id']);
            $table->uuid('establishment_id')->nullable()->change();
            $table->dropColumn(['key', 'deleted_at']);
        });
    }
};
