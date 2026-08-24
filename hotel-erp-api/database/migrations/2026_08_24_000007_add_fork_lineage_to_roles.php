<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ADR-0059 / D-076 — un rôle catalogue devient éditable par copie
 * transparente (« fork ») à la première modification, plutôt que par
 * un geste explicite de création. `forked_from_role_id` trace la
 * ligne catalogue d'origine d'un fork ; NULL pour un rôle catalogue
 * ou un rôle personnalisé créé explicitement (pas un fork).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->uuid('forked_from_role_id')->nullable()->after('metadata');
            $table->foreign('forked_from_role_id')->references('id')->on('roles')->nullOnDelete();
            $table->index('forked_from_role_id');
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropForeign(['forked_from_role_id']);
            $table->dropColumn('forked_from_role_id');
        });
    }
};
