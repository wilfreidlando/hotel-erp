<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 10 (23 août 2026) — `MinibarConsumption` déclare
 * `use SoftDeletes;` depuis toujours ; `minibar_consumptions` n'a
 * jamais eu de colonne `deleted_at`. Conséquence : **toute requête**
 * sur ce modèle échouait (`column minibar_consumptions.deleted_at
 * does not exist`), Eloquent ajoutant systématiquement la clause du
 * scope global. Trouvé en exerçant un check-out réel pour la première
 * fois depuis l'écriture d'`EnsureAllConsumptionImputedAction`
 * (Chantier 4) — même défaut de cohérence schéma/modèle déjà rencontré
 * sur `GuestPreference` (Chantier 24) et `PurchaseOrder`/etc. ailleurs
 * dans ce dépôt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('minibar_consumptions', function (Blueprint $table): void {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('minibar_consumptions', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
