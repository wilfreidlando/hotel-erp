<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 5, Lot 3 (ADR-0049) — `folio_charges` et `payments`
 * n'avaient aucune vraie colonne d'idempotence. `payments` simulait
 * une déduplication via `provider_reference`, sans contrainte unique
 * en base — une course concurrente pouvait créer deux paiements pour
 * la même intention. Même patron que `2026_08_01_000021_add_
 * idempotency_key_to_folios.php`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('folio_charges', function (Blueprint $table): void {
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->index('idempotency_key', 'folio_charges_idempotency_key_idx');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->index('idempotency_key', 'payments_idempotency_key_idx');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex('payments_idempotency_key_idx');
            $table->dropUnique('payments_idempotency_key_unique');
            $table->dropColumn('idempotency_key');
        });

        Schema::table('folio_charges', function (Blueprint $table): void {
            $table->dropIndex('folio_charges_idempotency_key_idx');
            $table->dropUnique('folio_charges_idempotency_key_unique');
            $table->dropColumn('idempotency_key');
        });
    }
};
