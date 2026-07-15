<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brands: a commercial identity (e.g. "Sunrise Resort", "Urban Express")
 * that groups one or more establishments under a common charter and
 * service standard. RLS-scoped by group.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->string('name');
            $table->string('code', 32)->nullable();           // short code used in URLs
            $table->text('description')->nullable();
            $table->jsonb('charter')->nullable();              // logo URL, colors, service standards
            $table->string('status', 32)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('group_id')->references('id')->on('groups')->restrictOnDelete();
            $table->unique(['group_id', 'code']);
            $table->index(['group_id', 'status']);
        });

        DB::statement('ALTER TABLE brands ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE brands FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY brand_tenant_isolation ON brands
            USING (
                group_id = current_setting('app.current_group_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS brand_tenant_isolation ON brands');
        DB::statement('ALTER TABLE brands DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('brands');
    }
};
