<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Establishments: the operational unit. A hotel, residence, resort,
 * motel, etc. — the level at which reservations, folios, and most
 * other operational data are scoped.
 *
 * This is the primary tenant unit for RLS. Every operational table
 * carries `establishment_id` and the canonical policy is
 * `establishment_id = current_setting('app.current_establishment_id')::uuid`.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('establishments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('brand_id')->nullable();
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->string('tax_id', 64)->nullable();
            $table->string('country_code', 2);                 // ISO 3166-1 alpha-2
            $table->string('timezone', 64)->default('UTC');    // IANA tz
            $table->string('currency', 3)->default('EUR');     // ISO 4217
            $table->unsignedTinyInteger('star_rating')->nullable(); // 1..5
            $table->string('category', 32)->nullable();        // hotel, residence, resort, motel, ...
            $table->string('status', 32)->default('draft');    // draft, active, paused, archived
            $table->jsonb('address')->nullable();              // {street, city, postal_code, country, ...}
            $table->jsonb('coordinates')->nullable();          // {lat, lng}
            $table->string('check_in_time', 5)->default('15:00'); // HH:MM
            $table->string('check_out_time', 5)->default('11:00');
            $table->jsonb('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('group_id')->references('id')->on('groups')->restrictOnDelete();
            $table->foreign('brand_id')->references('id')->on('brands')->nullOnDelete();
            $table->index(['group_id', 'status']);
            $table->index(['brand_id', 'status']);
            $table->index('country_code');
        });

        // Enable publication for PowerSync logical replication
        DB::statement("ALTER TABLE establishments REPLICA IDENTITY FULL");

        // Canonical tenant RLS policy
        DB::statement('ALTER TABLE establishments ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE establishments FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY establishment_tenant_isolation ON establishments
            USING (
                id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS establishment_tenant_isolation ON establishments');
        DB::statement('ALTER TABLE establishments DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('establishments');
    }
};
