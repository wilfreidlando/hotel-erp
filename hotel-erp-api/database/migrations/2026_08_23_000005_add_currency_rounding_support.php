<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 3 — M6-8ter/M30-15/D-032 : la règle d'arrondi est une
 * propriété de la devise, jamais une constante du système. Le franc
 * CFA (XAF) l'exprime au multiple de 25 sur le total à payer, avec
 * une ligne d'arrondi explicite pour que la somme des lignes reste
 * réconciliable avec le total.
 *
 * `currencies.decimal_places` existait déjà mais n'était consulté
 * nulle part dans les calculs (uniquement par `Currency::format()`,
 * un formateur d'affichage) — `rounding_increment` n'existait pas du
 * tout. `invoices` n'avait aucune colonne pour porter l'écart
 * d'arrondi explicite.
 *
 * Portée de ce chantier (arbitrée avec le porteur produit, 21 août
 * 2026) : le socle (devise → décimales/arrondi, ligne d'arrondi sur
 * UN document) est construit ici. Le cas où un folio est ventilé en
 * plusieurs factures (M30-Q2) reste un écart ouvert, à trancher avec
 * un comptable — non traité dans ce lot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('currencies', function (Blueprint $table): void {
            // NULL = pas d'incrément spécial : on arrondit à la plus
            // petite unité de la devise (10^-decimal_places). XAF
            // porte explicitement 25 (D-032).
            $table->decimal('rounding_increment', 12, 4)->nullable()->after('decimal_places');
        });

        Schema::table('invoices', function (Blueprint $table): void {
            // Écart entre le total exact (somme des lignes + taxes,
            // calculées sans arrondi intermédiaire — M30-14) et le
            // total arrondi effectivement dû (M30-15). Toujours
            // renseigné (0 quand aucun arrondi n'a été nécessaire),
            // jamais mélangé aux lignes de service.
            $table->decimal('rounding_adjustment', 12, 2)->default(0)->after('total');
        });

        // Aligne les devises XAF déjà en base (si elles existent) sur
        // la règle D-027/D-032 — decimal_places=0, incrément 25.
        DB::table('currencies')->where('code', 'XAF')->update([
            'decimal_places' => 0,
            'rounding_increment' => 25,
        ]);
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropColumn('rounding_adjustment');
        });

        Schema::table('currencies', function (Blueprint $table): void {
            $table->dropColumn('rounding_increment');
        });
    }
};
