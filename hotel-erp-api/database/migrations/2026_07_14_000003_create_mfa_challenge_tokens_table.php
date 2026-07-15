<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Short-lived, single-use MFA login challenge tokens.
 *
 * Vol.1 §Module 4: when a user has `mfa_enabled = true`, the
 * first step of the login flow returns a challenge token instead
 * of a real Sanctum access token. The client must then post it
 * back with a TOTP code to MfaLoginChallengeAction.
 *
 * We persist only the SHA-256 hash. The plaintext is returned
 * to the caller exactly once and never logged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mfa_challenge_tokens', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('establishment_id')->nullable();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();

            $table->index(['user_id', 'consumed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mfa_challenge_tokens');
    }
};
