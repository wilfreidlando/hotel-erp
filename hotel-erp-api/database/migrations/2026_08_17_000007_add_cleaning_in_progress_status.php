<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Chantier 17 — Outillage M2 (M2-É3 — état « en cours de nettoyage »).
 *
 * Ajoute `cleaning_in_progress` au CHECK constraint sur `rooms.status`.
 * Migration additive : la base actuelle n'utilise que les 8 statuts
 * existants, aucune ligne n'a besoin d'être modifiée.
 *
 * Référence : ADR-0046 §3.2, D-061bis.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Postgres permet de modifier un CHECK in-place uniquement si
        // on le supprime puis on le recrée — d'où l'opération en
        // deux temps.
        DB::statement('ALTER TABLE rooms DROP CONSTRAINT IF EXISTS rooms_status_check');
        DB::statement(<<<'SQL'
            ALTER TABLE rooms ADD CONSTRAINT rooms_status_check
            CHECK (status IN (
                'vacant_clean',
                'vacant_dirty',
                'cleaning_in_progress',
                'occupied_clean',
                'occupied_dirty',
                'inspected',
                'blocked',
                'out_of_service',
                'out_of_order'
            ))
        SQL);
    }

    public function down(): void
    {
        // Le `down()` est non-trivial : on rétrograde les chambres
        // éventuellement en `cleaning_in_progress` vers `vacant_dirty`
        // (l'état housekeeping le plus proche sémantiquement), puis
        // on retire la valeur du CHECK. Information métier potentiellement
        // perdue (était « en cours » vs « pas commencée ») — à signaler
        // explicitement par un événement `DowngradePerformed` le moment
        // venu. Hors scope de ce lot.
        DB::statement("UPDATE rooms SET status = 'vacant_dirty' WHERE status = 'cleaning_in_progress'");

        DB::statement('ALTER TABLE rooms DROP CONSTRAINT IF EXISTS rooms_status_check');
        DB::statement(<<<'SQL'
            ALTER TABLE rooms ADD CONSTRAINT rooms_status_check
            CHECK (status IN (
                'vacant_clean',
                'vacant_dirty',
                'occupied_clean',
                'occupied_dirty',
                'inspected',
                'blocked',
                'out_of_service',
                'out_of_order'
            ))
        SQL);
    }
};
