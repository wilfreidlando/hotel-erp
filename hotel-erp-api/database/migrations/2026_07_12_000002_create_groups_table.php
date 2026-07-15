<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Groups: the top of the multi-tenant hierarchy.
 *
 * A group is a holding (e.g. "Sunrise Hospitality Group") that owns
 * one or more brands, which in turn own one or more establishments.
 * Groups are global (no establishment_id) — they're the top of the
 * tree. RLS is still applied for the case where a group admin should
 * only see their own group, but the super admin can use the
 * `tenancy.disabled` flag to bypass.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->string('tax_id', 64)->nullable();        // SIREN / SIRET / EIN / equivalent
            $table->string('country_code', 2)->nullable();    // ISO 3166-1 alpha-2
            $table->string('status', 32)->default('active');  // active, paused, archived
            $table->jsonb('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('status');
        });

        // RLS — groups are at the top of the tenant tree; we use a
        // permissive policy that filters by an explicit `app.current_group_id`
        // setting set by the group admin's middleware. Platform admins
        // bypass RLS by running as the postgres superuser.
        DB::statement('ALTER TABLE groups ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE groups FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY group_isolation ON groups
            USING (
                id = current_setting('app.current_group_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS group_isolation ON groups');
        DB::statement('ALTER TABLE groups DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('groups');
    }
};
