<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 6 (M39) — Méta-enregistrement d'un document.
 *
 * Porte les colonnes *mutables* du document : statut, version courante, dates
 * d'anonymisation. Le **contenu** vit dans `document_versions` et n'est jamais
 * modifiable (cf. ADR-0054).
 *
 * `owner_type` est un enum fermé : guest | stay | invoice | employee | vendor |
 * contract | establishment. Cette fermeture évite les fuites cross-tables qu'un
 * MorphTo Eloquent ouvert aurait permises (cf. M39-1).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('category_id');
            $table->string('owner_type', 32);
            $table->uuid('owner_id');
            $table->string('title', 255);
            $table->string('status', 32)->default('active');
            $table->uuid('current_version_id')->nullable();
            $table->boolean('is_anonymised')->default(false);
            $table->timestampTz('anonymised_at')->nullable();
            $table->string('anonymisation_reason', 500)->nullable();
            $table->uuid('anonymised_by')->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->restrictOnDelete();
            $table->foreign('category_id')
                ->references('id')->on('document_categories')
                ->restrictOnDelete();
            $table->foreign('anonymised_by')
                ->references('id')->on('users')
                ->nullOnDelete();

            $table->index(['establishment_id', 'category_id']);
            $table->index(['establishment_id', 'owner_type', 'owner_id'], 'doc_owner_lookup');
            $table->index(['establishment_id', 'status']);
        });

        // Contraintes check pour enum fermé owner_type (M39-1)
        DB::statement(<<<'SQL'
            ALTER TABLE documents
            ADD CONSTRAINT documents_owner_type_check
            CHECK (owner_type IN ('guest','stay','invoice','employee','vendor','contract','establishment'))
        SQL);

        DB::statement('ALTER TABLE documents REPLICA IDENTITY FULL');
        DB::statement('ALTER TABLE documents ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE documents FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON documents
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
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON documents TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON documents');
        DB::statement('ALTER TABLE documents NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE documents DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('documents');
    }
};
