<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Chantier 28 — M8-É14 (en creusant) : `rate_plan_room_categories.id`
 * n'a jamais eu de défaut — la seule raison pour laquelle les
 * rattachements catégorie ↔ tarif du seeder fonctionnent est qu'il
 * pose lui-même un UUID explicite. `AttachRoomCategoriesAction`
 * (`syncWithPivotValues()`, chemin API réel) n'en pose aucun : tout
 * rattachement d'une catégorie à un tarif via l'écran ou l'API
 * échoue avec une violation `NOT NULL` (confirmé en tinker). Aucune
 * autre table pivot du dépôt n'a ce défaut — les autres (ex.
 * `room_category_equipment`) ont une clé primaire composite, sans
 * colonne `id` de substitution.
 *
 * `gen_random_uuid()` (natif PostgreSQL ≥ 13, pas d'extension requise)
 * plutôt qu'un UUID v7 applicatif (ADR-0003) : cette ligne est un pur
 * enregistrement de jonction, jamais lue pour son ordre temporel —
 * contrairement aux entités métier, aucun bénéfice à payer le coût
 * d'une génération applicative ici.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE rate_plan_room_categories ALTER COLUMN id SET DEFAULT gen_random_uuid()');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE rate_plan_room_categories ALTER COLUMN id DROP DEFAULT');
    }
};
