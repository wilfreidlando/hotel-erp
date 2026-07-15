<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * user_sessions (Module 4 — active session tracking).
 *
 * Each successful login creates one row. The `token_id` is the
 * Sanctum PersonalAccessToken primary key (nullable, since sessions
 * can be created from magic-link or webhook flows). The
 * `last_activity_at` is bumped on every authenticated request via
 * middleware; rows older than the configured TTL are pruned by
 * the `prune:user-sessions` console command.
 *
 * A user can have many concurrent sessions — "Sign out other
 * devices" revokes all rows except the current one.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('user_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->unsignedBigInteger('token_id')->nullable();
            $table->uuid('establishment_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('device_name', 128)->nullable();
            $table->string('platform', 64)->nullable();
            $table->string('browser', 64)->nullable();
            $table->boolean('is_current')->default(false);
            $table->timestamp('last_activity_at')->useCurrent();
            $table->timestamp('login_at')->useCurrent();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason', 256)->nullable();
            $table->uuid('revoked_by')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('establishment_id')->references('id')->on('establishments')->nullOnDelete();
            $table->foreign('revoked_by')->references('id')->on('users')->nullOnDelete();

            $table->index(['user_id', 'revoked_at']);
            $table->index(['user_id', 'last_activity_at']);
            $table->index(['establishment_id', 'last_activity_at']);
            $table->index('token_id');
        });

        // RLS — establishment-scoped where applicable. The
        // current_establishment_id policy lets a user see their
        // own sessions in the same tenant they belong to.
        DB::statement('ALTER TABLE user_sessions ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE user_sessions FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY user_sessions_tenant_isolation ON user_sessions
            USING (
                establishment_id IS NULL
                OR establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS user_sessions_tenant_isolation ON user_sessions');
        DB::statement('ALTER TABLE user_sessions DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('user_sessions');
    }
};
