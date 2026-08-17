<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SA-É2 (docs/01-metier/niveau-super-admin/README.md) — la création
 * d'un établissement était directe et immédiate, sans état d'attente
 * ni validation (cible : D-023, SA-10 à SA-13).
 *
 * Tout établissement au-delà du premier d'un groupe naît désormais
 * `pending_validation` (SA-10) — le Super administrateur approuve ou
 * refuse, motif obligatoire en cas de refus (SA-11). La validation ne
 * vaut pas mise en exploitation (SA-13, déjà géré par le statut
 * `draft` existant selon devise/taxes) : un établissement validé peut
 * encore attendre sa configuration avant `active`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE establishments NO FORCE ROW LEVEL SECURITY');
        }

        Schema::table('establishments', function (Blueprint $table) {
            $table->timestamp('validated_at')->nullable()->after('status');
            $table->uuid('validated_by')->nullable()->after('validated_at');
            $table->timestamp('rejected_at')->nullable()->after('validated_by');
            $table->string('rejection_reason', 512)->nullable()->after('rejected_at');

            $table->foreign('validated_by')->references('id')->on('users')->nullOnDelete();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE establishments FORCE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::table('establishments', function (Blueprint $table) {
            $table->dropForeign(['validated_by']);
            $table->dropColumn(['validated_at', 'validated_by', 'rejected_at', 'rejection_reason']);
        });
    }
};
