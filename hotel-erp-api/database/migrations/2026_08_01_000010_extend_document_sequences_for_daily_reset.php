<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_sequences', function (Blueprint $table): void {
            $table->string('date_key', 8)->nullable()->after('document_type');
            $table->unsignedBigInteger('current_value')->default(0)->after('reset_strategy');
        });

        Schema::table('document_sequences', function (Blueprint $table): void {
            $table->unique(
                ['establishment_id', 'document_type', 'date_key'],
                'document_sequences_daily_unique',
            );
            $table->index(
                ['establishment_id', 'document_type'],
                'document_sequences_establishment_type_idx',
            );
        });

        DB::statement(
            "COMMENT ON COLUMN document_sequences.date_key IS 'YYYYMMDD — when set, counter resets daily (per-day sequence used by Purchasing, Inventory, POS). NULL = yearly/continuous counter.'",
        );
    }

    public function down(): void
    {
        Schema::table('document_sequences', function (Blueprint $table): void {
            $table->dropUnique('document_sequences_daily_unique');
            $table->dropIndex('document_sequences_establishment_type_idx');
            $table->dropColumn(['date_key', 'current_value']);
        });
    }
};
