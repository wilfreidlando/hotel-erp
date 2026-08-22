<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 24 — M24-É12 : la levée de liste noire supprimait
 * physiquement la ligne `guest_blacklists` (`GuestController::liftBlacklist`
 * faisait `$g->blacklists()->delete()`), sans motif ni auteur ni date —
 * violation de la règle du dépôt « données client : jamais de
 * suppression physique » (.claude/rules/service.md).
 *
 * Registre durable, décidé par le porteur produit (option B) : une
 * entrée levée n'est plus supprimée, elle est marquée. L'historique
 * complet (motif de blacklist d'origine, motif de levée, auteurs,
 * dates) reste consultable indéfiniment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guest_blacklists', function (Blueprint $table): void {
            $table->timestamp('lifted_at')->nullable();
            $table->uuid('lifted_by_user_id')->nullable();
            $table->string('lift_reason')->nullable();

            $table->foreign('lifted_by_user_id')
                ->references('id')->on('users')
                ->nullOnDelete();
        });

        // L'unique constraint inconditionnelle (guest_id, establishment_id)
        // empêchait tout nouveau signalement après une levée — un même
        // couple guest/établissement ne peut légitimement avoir qu'UNE
        // entrée ACTIVE à la fois, mais peut en avoir plusieurs dans le
        // temps (posée, levée, reposée...).
        DB::statement('ALTER TABLE guest_blacklists DROP CONSTRAINT guest_blacklists_unique');
        DB::statement(
            'CREATE UNIQUE INDEX guest_blacklists_active_unique
             ON guest_blacklists (guest_id, establishment_id)
             WHERE lifted_at IS NULL'
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS guest_blacklists_active_unique');

        Schema::table('guest_blacklists', function (Blueprint $table): void {
            $table->dropForeign(['lifted_by_user_id']);
            $table->dropColumn(['lifted_at', 'lifted_by_user_id', 'lift_reason']);
        });

        Schema::table('guest_blacklists', function (Blueprint $table): void {
            $table->unique(['guest_id', 'establishment_id'], 'guest_blacklists_unique');
        });
    }
};
