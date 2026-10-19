<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * D-101 (27 août 2026) — suppression de la politique « jour férié ».
 *
 * Le produit ne gère pas de jour férié : aucun module ne consomme
 * `public_holidays` (M9/M30/Rate/Reservation/Billing : 0 consumer
 * trouvé en `grep` exhaustif). La table est vide
 * (`SELECT COUNT(*) FROM public_holidays` → 0). Aucun seeder, aucun
 * test Pest. Le porteur produit clarifie le 27 août 2026 : un jour
 * férié n'a pas de raison d'être dans le catalogue de politiques M6
 * et ne sera pas câblé.
 *
 * Discipline D-082 (transfert/suspension, 25 août 2026) appliquée :
 * retirer un concept invalidé plutôt que le laisser comme réglage
 * d'écran sans effet. `down()` intentionnellement vide — un rollback
 * ne doit pas ressusciter un concept abandonné.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('public_holidays');
    }

    public function down(): void
    {
        // Intentionnellement non recréée.
    }
};
