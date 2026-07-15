<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('taxes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('name');
            $table->string('code', 32);
            $table->string('type', 32); // vat, tourist_tax, service_charge, local
            $table->decimal('rate', 8, 4); // e.g. 0.1000 for 10%
            $table->decimal('min_amount', 12, 2)->nullable(); // minimum base amount
            $table->decimal('max_amount', 12, 2)->nullable(); // maximum taxable amount
            $table->string('applies_to', 32)->default('room_rate'); // room_rate, total, food, beverage, ...
            $table->boolean('is_inclusive')->default(false); // included in price vs added
            $table->string('status', 32)->default('active');
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->jsonb('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->restrictOnDelete();
            $table->unique(['establishment_id', 'code']);
            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'type']);
        });

        DB::statement('ALTER TABLE taxes REPLICA IDENTITY FULL');
        DB::statement('ALTER TABLE taxes ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE taxes FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY taxes_tenant_isolation ON taxes
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS taxes_tenant_isolation ON taxes');
        DB::statement('ALTER TABLE taxes DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('taxes');
    }
};
