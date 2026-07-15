<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permissions (Module 4 — Administration & Sécurité des accès).
 *
 * A permission is a stable, fine-grained capability identifier such
 * as `users.manage`, `roles.manage`, `configuration.manage`,
 * `reservations.create`, etc. The catalogue is seeded by the
 * application; consumers can add custom permissions but the
 * built-in set is the contract every UI relies on.
 *
 * Permissions are global (not tenant-scoped) — the assignment of
 * a permission to a role is also global (see `role_permissions`).
 * Per-establishment enforcement happens at the policy layer.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug', 96)->unique();
            $table->string('name', 128);
            $table->string('group', 64)->default('general');
            $table->string('description', 512)->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->index(['group', 'is_system']);
        });

        DB::statement('ALTER TABLE permissions ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE permissions FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY permissions_global_read ON permissions
            FOR SELECT
            USING (current_setting('app.bypass_rls', true) = 'true')
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS permissions_global_read ON permissions');
        DB::statement('ALTER TABLE permissions DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('permissions');
    }
};
