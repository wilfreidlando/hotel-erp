<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // HOTFIX-CHECKLIST Sprint HF1 T6:
        // Several models use SoftDeletes trait but the corresponding
        // tables were created without a `deleted_at` column, causing
        // Eloquent to add `WHERE deleted_at IS NULL` to every query —
        // which PostgreSQL rejects with "column does not exist".

        Schema::table('stock_movements', fn (Blueprint $t) => $t->softDeletes());
        Schema::table('invoice_lines', fn (Blueprint $t) => $t->softDeletes());
        Schema::table('invoice_taxes', fn (Blueprint $t) => $t->softDeletes());
        Schema::table('payments', fn (Blueprint $t) => $t->softDeletes());
        Schema::table('credit_note_lines', fn (Blueprint $t) => $t->softDeletes());
        Schema::table('cash_sessions', fn (Blueprint $t) => $t->softDeletes());
        Schema::table('receivables', fn (Blueprint $t) => $t->softDeletes());
    }

    public function down(): void
    {
        Schema::table('stock_movements', fn (Blueprint $t) => $t->dropSoftDeletes());
        Schema::table('invoice_lines', fn (Blueprint $t) => $t->dropSoftDeletes());
        Schema::table('invoice_taxes', fn (Blueprint $t) => $t->dropSoftDeletes());
        Schema::table('payments', fn (Blueprint $t) => $t->dropSoftDeletes());
        Schema::table('credit_note_lines', fn (Blueprint $t) => $t->dropSoftDeletes());
        Schema::table('cash_sessions', fn (Blueprint $t) => $t->dropSoftDeletes());
        Schema::table('receivables', fn (Blueprint $t) => $t->dropSoftDeletes());
    }
};
