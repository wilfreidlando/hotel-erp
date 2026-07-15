<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 3); // ISO 4217
            $table->string('name');
            $table->string('symbol', 8);
            $table->unsignedTinyInteger('decimal_places')->default(2);
            $table->string('decimal_separator', 4)->default(',');
            $table->string('thousands_separator', 4)->default(' ');
            $table->string('symbol_position', 8)->default('before'); // before, after
            $table->decimal('exchange_rate_to_base', 14, 6)->nullable(); // rate to EUR/USD base
            $table->string('base_currency', 3)->nullable(); // the reference currency
            $table->boolean('is_base')->default(false);
            $table->string('status', 32)->default('active');
            $table->jsonb('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->restrictOnDelete();
            $table->unique(['establishment_id', 'code']);
            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'is_base']);
        });

        DB::statement('ALTER TABLE currencies REPLICA IDENTITY FULL');
        DB::statement('ALTER TABLE currencies ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE currencies FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY currencies_tenant_isolation ON currencies
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS currencies_tenant_isolation ON currencies');
        DB::statement('ALTER TABLE currencies DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('currencies');
    }
};
