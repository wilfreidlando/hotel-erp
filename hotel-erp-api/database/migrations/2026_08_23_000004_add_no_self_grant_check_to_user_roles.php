<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Chantier 1 — V6 (chantier 0, vague 0.2) : aucune habilitation ne
 * peut être auto-attribuée. Permissions G3 l'interdit, D-022 pose
 * la seule exception (amorçage : `granted_by IS NULL` au premier
 * rôle d'un utilisateur créant son établissement).
 *
 * Jusqu'ici, cette règle n'était vérifiée nulle part au niveau base
 * — un oubli applicatif aurait pu créer une ligne `granted_by = user_id`
 * sans qu'aucune garde ne le refuse. Contrainte CHECK, garde mécanique
 * indépendante de la couche applicative (même discipline de défense
 * en profondeur que l'isolation par établissement).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(
            'ALTER TABLE user_roles ADD CONSTRAINT user_roles_no_self_grant_check '
            . 'CHECK (granted_by IS NULL OR granted_by <> user_id)'
        );
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE user_roles DROP CONSTRAINT user_roles_no_self_grant_check');
    }
};
