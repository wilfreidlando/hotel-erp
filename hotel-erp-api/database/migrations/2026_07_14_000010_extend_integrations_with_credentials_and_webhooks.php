<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module 5 — Integration extensions (Vol.1 §Module 5).
 *
 * Three tables that round out the third-party integration story
 * for a 15-year hotel manager:
 *
 *  - integration_api_credentials : secure storage of third-party
 *    credentials (API keys, OAuth tokens, merchant ids). Each
 *    row is tenant-scoped and tied to one Integration.
 *
 *  - integration_webhooks : outbound subscriptions. The platform
 *    POSTs domain events (e.g. BookingCreated, PaymentCaptured)
 *    to a configured URL. HMAC signature in the header lets the
 *    receiver verify the payload.
 *
 *  - integration_health_checks : rolling log of TestConnection
 *    results, used to surface "degraded mode" alerts (Vol.1
 *    Règle de gestion: "Un incident sur une intégration tierce
 *    déclenche une alerte et un mode dégradé").
 */
return new class extends Migration
{
    public function up(): void
    {
        // ─── Credentials ─────────────────────────────────────────────
        Schema::create('integration_api_credentials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('integration_id');
            $table->uuid('establishment_id');
            $table->string('key_name', 64);            // api_key, oauth_access_token, oauth_refresh_token, merchant_id, …
            $table->text('encrypted_value');          // Laravel Crypt::encryptString()
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_rotated_at')->nullable();
            $table->timestamps();

            $table->foreign('integration_id')->references('id')->on('integrations')->cascadeOnDelete();
            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->unique(['integration_id', 'key_name']);
        });

        // ─── Webhooks ───────────────────────────────────────────────
        Schema::create('integration_webhooks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('integration_id');
            $table->uuid('establishment_id');
            $table->string('event_pattern', 128);   // e.g. "booking.*" or "payment.captured"
            $table->string('target_url', 512);
            $table->string('secret', 64);           // HMAC key, never logged
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('timeout_seconds')->default(10);
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->timestamp('disabled_at')->nullable();
            $table->string('disabled_reason', 256)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('integration_id')->references('id')->on('integrations')->cascadeOnDelete();
            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->index(['is_active', 'event_pattern']);
        });

        // ─── Health checks (rolling log) ────────────────────────────
        Schema::create('integration_health_checks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('integration_id');
            $table->uuid('establishment_id');
            $table->string('status', 16);              // ok | slow | error
            $table->unsignedInteger('latency_ms')->nullable();
            $table->unsignedInteger('http_status')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('checked_at');
            $table->timestamps();

            $table->foreign('integration_id')->references('id')->on('integrations')->cascadeOnDelete();
            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->index(['integration_id', 'checked_at']);
        });

        // ─── Add consent to integrations ───────────────────────────
        // Vol.1 Règle de gestion: "Aucune donnée client ne doit être
        // transmise à un service tiers sans base légale ou
        // consentement approprié."
        Schema::table('integrations', function (Blueprint $table) {
            $table->string('consent_basis', 32)->default('none');   // none | contract | consent | legitimate_interest
            $table->text('consent_notes')->nullable();
            $table->boolean('shares_client_data')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('integrations', function (Blueprint $table) {
            $table->dropColumn(['consent_basis', 'consent_notes', 'shares_client_data']);
        });
        Schema::dropIfExists('integration_health_checks');
        Schema::dropIfExists('integration_webhooks');
        Schema::dropIfExists('integration_api_credentials');
    }
};
