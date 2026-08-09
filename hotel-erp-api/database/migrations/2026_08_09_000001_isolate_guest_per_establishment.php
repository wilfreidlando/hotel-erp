<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 1 — Isolation de la fiche client (M24-É1, M24-É2).
 *
 * Avant cette migration, la table `guests` était globale à la
 * plateforme — tout établissement de tout groupe voyait les
 * clients de tous les autres. Trois écarts fermés ici :
 *
 *   M24-É1 — La table `guests` n'avait aucun rattachement à un
 *            établissement. Fermeture : ajout d'`establishment_id`
 *            NOT NULL + RLS alignée sur ADR-0002.
 *
 *   M24-É2 — Le statut liste noire était global, donc bloquant
 *            dans toute la plateforme. Fermeture : la liste noire
 *            est désormais par établissement (D-033) ; un
 *            signalement dans A ne bloque pas B.
 *
 *   X4     — Toute surface établissement référençait des données
 *            globales ; ce maillon est fermé pour la fiche client.
 *
 * Règles cibles : M24-1 à M24-6 (propriété et périmètre) +
 *                 M24-20 à M22 (liste noire par établissement).
 *
 * Tables impactées :
 *   - guests (ajout establishment_id + RLS)
 *   - guest_emails (RLS)
 *   - guest_phones (RLS)
 *   - guest_preferences (RLS)
 *   - guest_establishment_profiles (déjà establishment_id ; RLS ajoutée)
 *
 * Le `GuestEstablishmentProfile` existait déjà (déjà bon shape)
 * et portait `establishment_id` — seule la RLS manquait.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ─── 1. guests : ajout establishment_id NOT NULL + RLS ────────
        // Étape 1 : ajouter la colonne en nullable pour permettre
        // l'ALTER même si des lignes existent (données de test
        // résiduelles).
        Schema::table('guests', function (Blueprint $table): void {
            $table->uuid('establishment_id')->nullable()->after('id');
        });

        // Étape 2 : purger les lignes orphelines (sans
        // establishment_id) — chantier 1 part d'une base propre
        // pour les fiches client. Ces lignes n'ont aucun
        // établissement d'origine traçable.
        DB::statement('DELETE FROM guests WHERE establishment_id IS NULL');

        // Étape 3 : déclarer NOT NULL + FK + indexes.
        Schema::table('guests', function (Blueprint $table): void {
            $table->uuid('establishment_id')->nullable(false)->change();
            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->index(['establishment_id', 'last_name']);
            $table->index(['establishment_id', 'email']);
        });

        // RLS — clause conforme à ADR-0002 et au contrat posé par
        // le ScopeToCurrentEstablishment middleware.
        DB::statement('ALTER TABLE guests ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE guests FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            DROP POLICY IF EXISTS tenant_isolation_guests ON guests
        SQL);
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation_guests ON guests
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
            WITH CHECK (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);

        // ─── 2. guest_emails : RLS par établissement parent ───────────
        // La table ne porte pas son propre establishment_id ;
        // l'isolation dérive du parent (guest). On exprime cela
        // par une sous-requête vers `guests` — c'est plus coûteux
        // qu'un idx direct mais garantit la cohérence si un guest
        // change d'établissement (ce qui ne devrait pas arriver).
        DB::statement('ALTER TABLE guest_emails ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE guest_emails FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            DROP POLICY IF EXISTS tenant_isolation_guest_emails ON guest_emails
        SQL);
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation_guest_emails ON guest_emails
            USING (
                EXISTS (
                    SELECT 1 FROM guests g
                    WHERE g.id = guest_emails.guest_id
                      AND g.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                )
                OR current_setting('app.bypass_rls', true) = 'true'
            )
            WITH CHECK (
                EXISTS (
                    SELECT 1 FROM guests g
                    WHERE g.id = guest_emails.guest_id
                      AND g.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                )
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);

        // ─── 3. guest_phones : idem ───────────────────────────────────
        DB::statement('ALTER TABLE guest_phones ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE guest_phones FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            DROP POLICY IF EXISTS tenant_isolation_guest_phones ON guest_phones
        SQL);
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation_guest_phones ON guest_phones
            USING (
                EXISTS (
                    SELECT 1 FROM guests g
                    WHERE g.id = guest_phones.guest_id
                      AND g.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                )
                OR current_setting('app.bypass_rls', true) = 'true'
            )
            WITH CHECK (
                EXISTS (
                    SELECT 1 FROM guests g
                    WHERE g.id = guest_phones.guest_id
                      AND g.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                )
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);

        // ─── 4. guest_preferences : idem ───────────────────────────────
        DB::statement('ALTER TABLE guest_preferences ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE guest_preferences FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            DROP POLICY IF EXISTS tenant_isolation_guest_preferences ON guest_preferences
        SQL);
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

        // ─── 5. guest_establishment_profiles : établissement direct ───
        // La table porte déjà establishment_id. On aligne la RLS
        // sur le contrat ADR-0002.
        DB::statement('ALTER TABLE guest_establishment_profiles ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE guest_establishment_profiles FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            DROP POLICY IF EXISTS tenant_isolation_guest_establishment_profiles
                ON guest_establishment_profiles
        SQL);
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation_guest_establishment_profiles
                ON guest_establishment_profiles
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
        // Retour en arrière : on retire la RLS et la colonne.
        DB::statement('DROP POLICY IF EXISTS tenant_isolation_guests ON guests');
        DB::statement('ALTER TABLE guests DISABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE guests NO FORCE ROW LEVEL SECURITY');

        DB::statement('DROP POLICY IF EXISTS tenant_isolation_guest_emails ON guest_emails');
        DB::statement('ALTER TABLE guest_emails DISABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE guest_emails NO FORCE ROW LEVEL SECURITY');

        DB::statement('DROP POLICY IF EXISTS tenant_isolation_guest_phones ON guest_phones');
        DB::statement('ALTER TABLE guest_phones DISABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE guest_phones NO FORCE ROW LEVEL SECURITY');

        DB::statement('DROP POLICY IF EXISTS tenant_isolation_guest_preferences ON guest_preferences');
        DB::statement('ALTER TABLE guest_preferences DISABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE guest_preferences NO FORCE ROW LEVEL SECURITY');

        DB::statement('DROP POLICY IF EXISTS tenant_isolation_guest_establishment_profiles ON guest_establishment_profiles');
        DB::statement('ALTER TABLE guest_establishment_profiles DISABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE guest_establishment_profiles NO FORCE ROW LEVEL SECURITY');

        Schema::table('guests', function (Blueprint $table): void {
            $table->dropForeign(['establishment_id']);
            $table->dropIndex(['establishment_id', 'last_name']);
            $table->dropIndex(['establishment_id', 'email']);
            $table->dropColumn('establishment_id');
        });
    }
};
