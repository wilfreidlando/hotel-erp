<?php

declare(strict_types=1);

use App\Domain\Integration\Models\IntegrationStatus;
use App\Domain\Integration\Models\IntegrationType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integrations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('type', 32);          // IntegrationType value
            $table->string('status', 16);         // IntegrationStatus value
            $table->string('name', 64);
            $table->string('description', 255)->nullable();
            $table->string('endpoint_url', 512)->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['establishment_id', 'type']);
            $table->index(['establishment_id', 'status']);
            $table->index(['type', 'status']);
        });

        // RLS: tenant isolation + active status
        DB::statement('ALTER TABLE integrations ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE integrations FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON integrations
                FOR ALL USING (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                );
        SQL);
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON integrations TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY tenant_isolation ON integrations');
        Schema::dropIfExists('integrations');
    }
};
