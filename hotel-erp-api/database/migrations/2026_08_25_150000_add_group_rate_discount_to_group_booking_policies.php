<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ADR-0063 — le tarif de groupe est une remise automatique portée par
 * la politique elle-même, appliquée dès `min_rooms_for_group_rate`
 * atteint (plutôt qu'un code promotionnel saisi manuellement, arbitré
 * par le porteur produit). `null` = aucune remise, comportement
 * inchangé — cohérent avec le reste du catalogue M6 (absence de
 * politique ou de valeur = permissif).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_booking_policies', function (Blueprint $table) {
            $table->decimal('group_rate_discount_percent', 5, 2)->nullable()->after('min_rooms_for_group_rate');
        });
    }

    public function down(): void
    {
        Schema::table('group_booking_policies', function (Blueprint $table) {
            $table->dropColumn('group_rate_discount_percent');
        });
    }
};
