<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 6 — Phase 1 — Table polymorphique unique pour TOUTES les
 * images de la plateforme (M2 Room, M3 RoomCategory, futur M34 Product,
 * M16 MaintenanceTicket, M39 Document, etc.).
 *
 * Décisions de design (validées par le porteur produit, 19 août 2026) :
 *  - `subject_type` est un VARCHAR libre (FQCN), **aucun CHECK
 *    constraint**. Un nouveau module qui s'attache = un nouveau
 *    FQCN, sans migration.
 *  - `kind` est un VARCHAR libre, **aucun enum**. Le code métier
 *    consomme des chaînes ; le schéma n'impose rien.
 *  - RLS sur `establishment_id` (mêmes patterns que `documents`).
 *  - `metadata` en JSONB pour les spécificités par usage (x/y/rotation
 *    pour les plans, dimensions pour les photos, etc.) sans bloquer
 *    le schéma.
 *  - Soft delete via `deleted_at` (filet RGPD + recouvrement).
 *  - `checksum_sha256` (SHA-256 hex) posé à la dépose, vérifié à la
 *    lecture (cf. ADR-0051 §3.5).
 *  - `superseded_at` : remplace `deleted_at` pour le pattern append-only ;
 *    une nouvelle attachement peut invalider l'ancien sans le supprimer.
 *  - `anonymised_at` / `anonymised_by` : support RGPD (M39-9).
 *
 * Volumétrie attendue : 1-N images par subject (galerie + primary),
 * pas de million-row par subject. Indexes :
 *  - `(subject_type, subject_id, kind, deleted_at)` : lookup principal
 *  - `(establishment_id, created_at)` : listes paginées
 *  - `is_primary` filtré : galerie
 *  - `display_order` : tri galerie
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_attachments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');

            // Polymorphisme libre — VARCHAR, pas d'enum.
            $table->string('subject_type', 255);
            $table->uuid('subject_id');

            // Kind libre — VARCHAR, pas d'enum.
            $table->string('kind', 64);

            // S3 + intégrité
            $table->string('storage_key', 512);
            $table->string('checksum_sha256', 64);
            $table->string('mime_type', 128);
            $table->bigInteger('size_bytes');
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();

            // Présentation
            $table->text('caption')->nullable();
            $table->integer('display_order')->default(0);
            $table->boolean('is_primary')->default(false);

            // Extensibilité par usage (sans migration)
            $table->jsonb('metadata')->nullable();

            // Audit
            $table->uuid('created_by');
            $table->timestamp('created_at')->useCurrent();

            // Cycle de vie
            $table->timestamp('superseded_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->uuid('deleted_by')->nullable();

            // RGPD
            $table->timestamp('anonymised_at')->nullable();
            $table->uuid('anonymised_by')->nullable();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->restrictOnDelete();
            $table->foreign('created_by')
                ->references('id')->on('users')
                ->restrictOnDelete();
            $table->foreign('deleted_by')
                ->references('id')->on('users')
                ->nullOnDelete();
            $table->foreign('anonymised_by')
                ->references('id')->on('users')
                ->nullOnDelete();
        });

        // Index principal : lookup par subject + kind
        DB::statement('CREATE INDEX media_subject_kind_active_idx ON media_attachments (subject_type, subject_id, kind, deleted_at) WHERE deleted_at IS NULL');
        // Liste paginée par établissement
        DB::statement('CREATE INDEX media_establishment_created_idx ON media_attachments (establishment_id, created_at DESC)');
        // Photo principale — partiel, une seule primary par subject
        DB::statement('CREATE UNIQUE INDEX media_primary_unique_idx ON media_attachments (subject_type, subject_id, kind) WHERE is_primary = true AND deleted_at IS NULL');
        // Soft-delete
        DB::statement('CREATE INDEX media_deleted_at_idx ON media_attachments (deleted_at) WHERE deleted_at IS NOT NULL');

        // RLS — tenant isolation
        DB::statement('ALTER TABLE media_attachments ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE media_attachments FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON media_attachments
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
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON media_attachments TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON media_attachments');
        DB::statement('ALTER TABLE media_attachments DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('media_attachments');
    }
};