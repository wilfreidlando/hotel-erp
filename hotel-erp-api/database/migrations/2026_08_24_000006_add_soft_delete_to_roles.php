<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 26 — dette technique fermée.
 *
 * `DeleteCustomRoleAction` faisait un `DELETE` physique sur `roles`
 * après avoir révoqué (soft) les `user_roles` qui le référençaient.
 * La contrainte `user_roles_role_id_foreign` est `restrictOnDelete()`
 * (délibérée — un `user_role` révoqué reste une ligne réelle, jamais
 * supprimée, P8) : un rôle personnalisé ayant eu ne serait-ce qu'un
 * porteur, même révoqué depuis, ne pouvait donc plus jamais être
 * supprimé — violation de contrainte à chaque tentative.
 *
 * Correction : `roles` devient soft-deletable, cohérent avec le
 * patron déjà en place sur `users` et la majorité des modèles
 * métier du dépôt. `DeleteCustomRoleAction::execute()` n'a besoin
 * d'aucun changement — `Model::delete()` devient automatiquement un
 * soft delete une fois `SoftDeletes` posé sur `Role`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->timestamp('deleted_at')->nullable()->after('metadata');
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropColumn('deleted_at');
        });
    }
};
