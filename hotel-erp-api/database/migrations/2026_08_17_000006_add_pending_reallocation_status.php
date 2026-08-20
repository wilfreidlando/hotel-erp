<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Chantier 16 — Outillage M1 (M1-14 : signalement des réservations
 * existantes lors d'une mise en pause).
 *
 * Le CHECK constraint sur `reservations.status` doit accepter le
 * nouveau statut `PENDING_REALLOCATION` ajouté à l'enum PHP
 * `ReservationStatus`. Postgres ne peut pas modifier un CHECK
 * in-place via `ALTER COLUMN ... DROP CHECK / ADD CHECK` sans nommer
 * explicitement la contrainte ; on détruit et on recrée.
 *
 * La migration de l'enum PHP se fait dans le même commit pour
 * garantir la cohérence (cf. ADR-0036 sur l'auto-discovery des
 * listeners et l'importance de ne pas introduire d'écart entre
 * l'enum et la base).
 *
 * Référence : ADR-0043 §3.1, D-057.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_status_check');
        DB::statement(<<<'SQL'
            ALTER TABLE reservations
            ADD CONSTRAINT reservations_status_check
            CHECK (status IN (
                'DRAFT',
                'PENDING',
                'CONFIRMED',
                'GUARANTEED',
                'CHECKED_IN',
                'CHECKED_OUT',
                'CANCELLED',
                'NO_SHOW',
                'PENDING_REALLOCATION'
            ))
        SQL);

        // Index partiel pour le resolver — "toutes les réservations à
        // traiter suite à une mise en pause de l'établissement courant".
        // Colonne réelle `check_in_date` (corrigé le 18 août 2026 — la
        // colonne `arrival_date` n'existe pas dans `reservations`, cf.
        // 2026_07_15_210000_create_reservations_table.php).
        DB::statement(<<<'SQL'
            CREATE INDEX IF NOT EXISTS reservations_pending_reallocation_idx
            ON reservations (establishment_id, check_in_date)
            WHERE status = 'PENDING_REALLOCATION'
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS reservations_pending_reallocation_idx');

        // Toute ligne en `PENDING_REALLOCATION` repasse en `CONFIRMED`
        // — opération destructive (information métier perdue) mais
        // strictement réversible au sens du rollback logique : on
        // n'efface pas la ligne, on la rétrograde.
        DB::statement("UPDATE reservations SET status = 'CONFIRMED' WHERE status = 'PENDING_REALLOCATION'");

        DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_status_check');
        DB::statement(<<<'SQL'
            ALTER TABLE reservations
            ADD CONSTRAINT reservations_status_check
            CHECK (status IN (
                'DRAFT', 'PENDING', 'CONFIRMED', 'GUARANTEED',
                'CHECKED_IN', 'CHECKED_OUT', 'CANCELLED', 'NO_SHOW'
            ))
        SQL);
    }
};
