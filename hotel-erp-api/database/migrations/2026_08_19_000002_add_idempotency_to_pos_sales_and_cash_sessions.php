<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 5, Lot 4 (ADR-0049) — même patron que
 * `2026_08_01_000021_add_idempotency_key_to_folios.php` : une remontée
 * hors-ligne rejouée après coupure doit pouvoir se reconnaître.
 *
 * `pos_sales` porte deux clés distinctes, pas une seule : la création
 * (`idempotency_key`) et le règlement (`settle_idempotency_key`) sont
 * deux opérations séparées dans le temps sur la même ligne — les
 * confondre romprait la ré-idempotence de l'une des deux si le client
 * réutilisait la même clé pour les deux appels.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_sales', function (Blueprint $table): void {
            $table->string('idempotency_key', 64)->nullable()->after('id');
            $table->string('settle_idempotency_key', 64)->nullable()->after('idempotency_key');
            $table->unique('idempotency_key');
            $table->unique('settle_idempotency_key');
        });

        Schema::table('cash_sessions', function (Blueprint $table): void {
            $table->string('idempotency_key', 64)->nullable()->after('id');
            $table->string('close_idempotency_key', 64)->nullable()->after('idempotency_key');
            $table->unique('idempotency_key');
            $table->unique('close_idempotency_key');
        });
    }

    public function down(): void
    {
        Schema::table('pos_sales', function (Blueprint $table): void {
            $table->dropUnique(['idempotency_key']);
            $table->dropUnique(['settle_idempotency_key']);
            $table->dropColumn(['idempotency_key', 'settle_idempotency_key']);
        });

        Schema::table('cash_sessions', function (Blueprint $table): void {
            $table->dropUnique(['idempotency_key']);
            $table->dropUnique(['close_idempotency_key']);
            $table->dropColumn(['idempotency_key', 'close_idempotency_key']);
        });
    }
};
