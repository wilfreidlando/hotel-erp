<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // HOTFIX-CHECKLIST Sprint HF1 T11:
        // CheckInOutController accepts idempotency_key in the payload
        // and forwards it to OpenFolioAction, but the column doesn't
        // exist on the folios table, so the value is dropped silently.
        Schema::table('folios', function (Blueprint $table): void {
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->index('idempotency_key', 'folios_idempotency_key_idx');
        });
    }

    public function down(): void
    {
        Schema::table('folios', function (Blueprint $table): void {
            $table->dropIndex('folios_idempotency_key_idx');
            $table->dropUnique('folios_idempotency_key_unique');
            $table->dropColumn('idempotency_key');
        });
    }
};
