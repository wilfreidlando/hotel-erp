<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D-102a (29 août 2026) — Bug B3.
 *
 * `FolioChargeabilityGuard` lit `effective_from` / `effective_until`
 * sur `guarantee_policies` depuis le 25 août 2026
 * (`app/Domain/Folio/Services/FolioChargeabilityGuard.php:104,110`)
 * pour décider si une garantie est active à une date donnée
 * (date d'encaissement, date de départ). Les colonnes n'existaient
 * pas — fallback `null`, branche jamais prise. Mort silencieux.
 *
 * Choix D-102a : **ajouter les colonnes** plutôt que retirer la
 * lecture. La logique métier temporelle existe, l'opérateur peut
 * vouloir une garantie active seulement sur une période (été
 * uniquement, hors travaux, etc.). Cohérent avec `taxes` et
 * `overbooking_policies` qui portent déjà `effective_from/until`.
 *
 * Colonnes nullable = comportement inchangé en leur absence, ce qui
 * préserve l'idempotence des seeders existants (clé naturelle
 * `(establishment_id, code)`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guarantee_policies', function (Blueprint $table) {
            $table->date('effective_from')->nullable()->after('take_guarantee_after_hours');
            $table->date('effective_until')->nullable()->after('effective_from');
        });
    }

    public function down(): void
    {
        Schema::table('guarantee_policies', function (Blueprint $table) {
            $table->dropColumn(['effective_from', 'effective_until']);
        });
    }
};