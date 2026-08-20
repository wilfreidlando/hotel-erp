<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extend the `payments` table to become a unified money-movement ledger.
 *
 * Adds a `kind` column to distinguish settlement | deposit | partial |
 * refund | adjustment. Backward-compatible: existing rows default
 * to 'SETTLEMENT' (the historical meaning).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('kind', 16)->default('SETTLEMENT')->index()
                ->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn('kind');
        });
    }
};
