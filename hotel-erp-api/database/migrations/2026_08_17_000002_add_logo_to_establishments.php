<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 16 — Outillage M1 (M1-18 — identité établissement : logo).
 *
 * Ajoute la colonne `logo_url` (URL ou chemin S3) à la table
 * `establishments`. Distinct de `Brand.charter.logo_url` qui porte
 * le logo de l'enseigne — ici c'est le logo **propre** de
 * l'établissement (utilisé sur les documents émis en son nom :
 * facture, fiche de police, reçu).
 *
 * Référence : M1-18 (établissement porte logo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('establishments', function (Blueprint $table) {
            $table->string('logo_url', 512)->nullable()->after('legal_name');
        });
    }

    public function down(): void
    {
        Schema::table('establishments', function (Blueprint $table) {
            $table->dropColumn('logo_url');
        });
    }
};
