<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 6 (M39) — Journal append-only des accès aux documents.
 *
 * Trace toute action sur un document : dépose, consultation, téléchargement,
 * anonymisation, signature. Aucune mise à jour, aucune suppression — la trace
 * est elle-même immuable (P8, M39-11).
 *
 * Suit le pattern de `audit_logs` mais isolée par établissement (RLS) pour
 * que la consultation du journal par un administrateur d'établissement ne
 * révèle rien d'un autre tenant.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_access_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('document_id');
            $table->uuid('version_id')->nullable();
            $table->uuid('actor_id')->nullable();
            $table->uuid('terminal_id')->nullable();
            $table->string('action', 32); // viewed | downloaded | anonymised | signed | stored
            $table->string('reason', 500)->nullable();
            $table->string('request_id', 64)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->restrictOnDelete();
            $table->foreign('document_id')
                ->references('id')->on('documents')
                ->restrictOnDelete();
            // `version_id` est une référence informationnelle seulement —
            // pas de FK. document_versions est append-only et tenant-scopé
            // (RLS) ; une FK imposerait un SELECT FOR KEY SHARE qui bute
            // sur l'absence de REFERENCES effective via RLS pour le rôle
            // `app_user`. L'intégrité est vérifiée à l'application (cf.
            // `RetrieveDocumentAction`).
            $table->foreign('actor_id')
                ->references('id')->on('users')
                ->nullOnDelete();

            $table->index(['establishment_id', 'created_at']);
            $table->index(['document_id', 'created_at']);
            $table->index(['actor_id', 'created_at']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE document_access_logs
            ADD CONSTRAINT document_access_logs_action_check
            CHECK (action IN ('viewed','downloaded','anonymised','signed','stored','anonymised_already'))
        SQL);

        DB::statement('ALTER TABLE document_access_logs REPLICA IDENTITY FULL');
        DB::statement('ALTER TABLE document_access_logs ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE document_access_logs FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON document_access_logs
                FOR ALL
                USING (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                )
                WITH CHECK (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                );
        SQL);
        // SELECT + INSERT seulement — append-only (M39-11)
        DB::statement('GRANT SELECT, INSERT ON document_access_logs TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON document_access_logs');
        DB::statement('ALTER TABLE document_access_logs NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE document_access_logs DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('document_access_logs');
    }
};
