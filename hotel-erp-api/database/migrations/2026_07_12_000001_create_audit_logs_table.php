<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only audit log.
 *
 * Global table (no RLS) so platform admins can read it across tenants
 * for compliance and incident investigation. Writes are append-only;
 * there are no updated_at or deleted_at columns by design.
 *
 * Captured fields: actor (user or null), terminal (or null), the
 * affected entity (polymorphic), the diff (JSON), the request
 * context (IP, user agent, request id), and the establishment
 * (denormalized for fast filtering in multi-tenant queries).
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('action', 64);            // created, updated, deleted, restored, + domain events
            $table->string('auditable_type', 128);
            $table->uuid('auditable_id');
            $table->uuid('establishment_id')->nullable();
            $table->uuid('actor_id')->nullable();         // user id
            $table->uuid('terminal_id')->nullable();       // terminal id (for offline actions)
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->uuid('request_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index(['establishment_id', 'created_at']);
            $table->index(['actor_id', 'created_at']);
            $table->index(['action', 'created_at']);
            $table->index('request_id');
        });

        // Append-only enforcement: revoke UPDATE and DELETE, grant only INSERT + SELECT.
        // (The app connects as app_user; the postgres superuser can still purge
        // for legal retention requirements.)
        DB::statement('REVOKE UPDATE, DELETE ON audit_logs FROM app_user');
        DB::statement('GRANT INSERT, SELECT ON audit_logs TO app_user');
    }

    public function down(): void
    {
        DB::statement('REVOKE ALL ON audit_logs FROM app_user');
        Schema::dropIfExists('audit_logs');
    }
};
