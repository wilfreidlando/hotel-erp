<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * user_invitations (Module 4 — onboarding flow).
 *
 * A platform admin / group admin / establishment admin can invite a
 * new user to an establishment by email. The invitation carries a
 * signed token (hashed at rest) and an expiry. Accepting the
 * invitation creates the `users` row (or attaches to an existing
 * one if the email already exists) and writes a `user_roles` row.
 *
 * The `token_hash` is the SHA-256 of the cleartext token — the
 * raw token is only ever returned to the inviter (admin console)
 * and to the invitee via email. We never store the cleartext.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('user_invitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('role_id');
            $table->string('email', 191);
            $table->string('name', 128)->nullable();
            $table->string('token_hash', 128)->unique();
            $table->uuid('invited_by')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->uuid('accepted_by_user_id')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->uuid('revoked_by')->nullable();
            $table->string('revoked_reason', 256)->nullable();
            $table->string('locale', 10)->default('fr');
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->foreign('role_id')->references('id')->on('roles')->restrictOnDelete();
            $table->foreign('invited_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('accepted_by_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('revoked_by')->references('id')->on('users')->nullOnDelete();

            $table->index(['establishment_id', 'email']);
            $table->index(['email', 'accepted_at']);
            $table->index(['expires_at', 'accepted_at']);
        });

        // RLS — establishment-scoped
        DB::statement('ALTER TABLE user_invitations ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE user_invitations FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY user_invitations_tenant_isolation ON user_invitations
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS user_invitations_tenant_isolation ON user_invitations');
        DB::statement('ALTER TABLE user_invitations DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('user_invitations');
    }
};
