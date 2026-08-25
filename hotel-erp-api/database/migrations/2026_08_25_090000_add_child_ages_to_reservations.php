<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 30 — M9, `ChildrenPolicy`.
 *
 * `reservations.children` ne portait qu'un total, jamais les âges
 * individuels — pourtant `ChildrenPolicy.free_age_threshold`/
 * `child_age_max` exigent l'âge de chaque enfant pour décider
 * gratuité/tarif réduit/adulte. Sans cette colonne, la politique ne
 * peut être appliquée que par une approximation qui s'écarte de ce
 * que l'établissement a réellement configuré — écarté, sur arbitrage
 * du porteur produit (Chantier 30).
 *
 * `child_ages` : tableau JSON d'entiers, un élément par enfant,
 * même longueur que `children` (validé côté application, pas en
 * contrainte SQL — cohérent avec le reste du schéma `reservations`,
 * qui ne porte aucune contrainte CHECK inter-colonnes).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->jsonb('child_ages')->nullable()->after('children');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropColumn('child_ages');
        });
    }
};
