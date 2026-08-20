<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 6 (M39) — Catalogue des catégories documentaires par établissement.
 *
 * Définit la nature d'un document, ses droits d'accès par défaut, son mode
 * de chiffrement, et — purement informatif, jamais lu par du code — sa durée
 * de conservation indicative (cf. ADR-0052 §3.3).
 *
 * Règles P8 (rien ne disparaît) : pas de softDeletes, pas de hard delete prévu.
 * Les catégories sont paramétrables par établissement ; aucune catégorie n'est
 * partagée entre établissements.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_categories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 64);
            $table->string('label_fr', 191);
            $table->string('label_en', 191);
            $table->unsignedInteger('retention_days')->nullable();
            $table->boolean('is_anonymisable')->default(true);
            $table->boolean('requires_signature')->default(false);
            $table->boolean('contains_pii')->default(false);
            $table->jsonb('default_rights')->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')
                ->on('establishments')
                ->restrictOnDelete();
            $table->unique(['establishment_id', 'code'], 'doc_cat_unique_per_est');
            $table->index(['establishment_id']);
        });

        DB::statement('ALTER TABLE document_categories REPLICA IDENTITY FULL');
        DB::statement('ALTER TABLE document_categories ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE document_categories FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON document_categories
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
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON document_categories TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON document_categories');
        DB::statement('ALTER TABLE document_categories NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE document_categories DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('document_categories');
    }
};
