<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 6 (M39) — Contenu immuable d'une version de document.
 *
 * Append-only au niveau PostgreSQL (cf. ADR-0054) :
 *   - REVOKE UPDATE, DELETE sur `app_user` (cf. migration 000006).
 *   - Trigger BEFORE UPDATE OR DELETE qui lève une exception explicite.
 *
 * Les colonnes `checksum_sha256`, `mime_type`, `size_bytes`, `storage_key`
 * sont les invariants d'intégrité. Un `is_anonymised = true` indique que le
 * contenu a été remplacé par le sentinel RGPD (cf. ADR-0052 §3.1).
 *
 * Pas de `updated_at`, pas de `deleted_at` — l'immutabilité est totale.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_versions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('document_id');
            $table->unsignedInteger('version_number');
            $table->string('storage_key', 512);
            $table->char('checksum_sha256', 64);
            $table->string('mime_type', 128);
            $table->bigInteger('size_bytes');
            $table->string('encryption_key_id', 64)->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->boolean('is_anonymised')->default(false);
            $table->jsonb('pii_payload_encrypted')->nullable();
            $table->uuid('created_by');
            $table->timestampTz('created_at')->useCurrent();

            $table->foreign('document_id')
                ->references('id')->on('documents')
                ->restrictOnDelete();
            $table->foreign('created_by')
                ->references('id')->on('users')
                ->restrictOnDelete();

            $table->unique(['document_id', 'version_number'], 'doc_ver_unique_per_doc');
            $table->unique(['storage_key'], 'doc_ver_storage_key_unique');
            $table->index(['document_id']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE document_versions
            ADD CONSTRAINT document_versions_version_number_positive
            CHECK (version_number > 0)
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE document_versions
            ADD CONSTRAINT document_versions_size_non_negative
            CHECK (size_bytes >= 0)
        SQL);

        DB::statement('ALTER TABLE document_versions REPLICA IDENTITY FULL');
        DB::statement('ALTER TABLE document_versions ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE document_versions FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON document_versions
                FOR ALL
                USING (
                    EXISTS (
                        SELECT 1 FROM documents d
                        WHERE d.id = document_versions.document_id
                          AND d.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    )
                    OR current_setting('app.bypass_rls', true) = 'true'
                )
                WITH CHECK (
                    EXISTS (
                        SELECT 1 FROM documents d
                        WHERE d.id = document_versions.document_id
                          AND d.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    )
                    OR current_setting('app.bypass_rls', true) = 'true'
                );
        SQL);
        // SELECT + INSERT seulement — UPDATE et DELETE sont retirés en 000006
        DB::statement('GRANT SELECT, INSERT ON document_versions TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON document_versions');
        DB::statement('ALTER TABLE document_versions NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE document_versions DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('document_versions');
    }
};
