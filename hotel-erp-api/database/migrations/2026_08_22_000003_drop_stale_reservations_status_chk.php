<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Corrige un défaut de migration (M1-14 / M9, découvert le 21 août
 * 2026 en écrivant les tests de
 * `NotifyExistingReservationsOnPause`).
 *
 * La table `reservations` porte, depuis sa création
 * (2026_07_15_210000_create_reservations_table.php), une contrainte
 * CHECK nommée `reservations_status_chk` (abréviation « chk »).
 *
 * `2026_08_17_000006_add_pending_reallocation_status.php`, censée
 * ajouter `PENDING_REALLOCATION` aux statuts autorisés, exécute
 * `DROP CONSTRAINT IF EXISTS reservations_status_check` (orthographe
 * complète « check », pas « chk ») — un nom qui ne correspond à
 * AUCUNE contrainte existante. Le `DROP` est un no-op silencieux
 * (`IF EXISTS`), puis la migration **ajoute** une seconde contrainte,
 * `reservations_status_check`, qui inclut bien `PENDING_REALLOCATION`.
 *
 * Résultat : les DEUX contraintes coexistent sur la table. Postgres
 * les impose en ET logique — la nouvelle contrainte autorise
 * `PENDING_REALLOCATION`, mais l'ancienne (`_chk`, jamais supprimée)
 * ne l'autorise pas. Toute tentative d'écrire ce statut échoue avec
 * `violates check constraint "reservations_status_chk"`,
 * silencieusement, depuis le 17 août 2026 — la fonctionnalité que la
 * migration prétendait livrer n'a jamais fonctionné.
 *
 * Cette migration supprime la contrainte fantôme sous son vrai nom.
 * La contrainte `reservations_status_check` (avec
 * `PENDING_REALLOCATION`) reste seule et fait foi.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_status_chk');
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE reservations
            ADD CONSTRAINT reservations_status_chk CHECK (
                status IN (
                    'DRAFT', 'PENDING', 'CONFIRMED', 'GUARANTEED',
                    'CHECKED_IN', 'CHECKED_OUT',
                    'CANCELLED', 'NO_SHOW'
                )
            )
        SQL);
    }
};
