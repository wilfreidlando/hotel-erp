<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 — Suppression de `room_category_photos` au profit de
 * `media_attachments` (polymorphe).
 *
 * On est en dev, pas en production. Pas de migration de données à
 * préserver : la table legacy est supprimée, et toutes les références
 * (model, controller, action UploadPhotoAction côté M3) sont migrées
 * vers le nouveau service polymorphe MediaAttachmentService.
 *
 * Les pages UI (room-categories-list-page) seront refactorées
 * séparément pour utiliser `<MediaGallery subject_type="RoomCategory" … />`
 * à la place de l'UI legacy.
 *
 * C'est le complément direct de la migration `2026_07_12_000011_create_room_category_photos_table.php`.
 * Les deux RLS policies legacy sont aussi retirées.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Retrait des policies RLS legacy d'abord (sinon drop table bloque).
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON room_category_photos');

        Schema::dropIfExists('room_category_photos');
    }

    public function down(): void
    {
        // Recréation de la table legacy si rollback nécessaire.
        Schema::create('room_category_photos', function (Blueprint $table): void {
            $table->id();
            $table->uuid('room_category_id');
            $table->uuid('establishment_id');
            $table->string('s3_url', 512);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();

            $table->index(['room_category_id', 'display_order']);
        });
    }
};