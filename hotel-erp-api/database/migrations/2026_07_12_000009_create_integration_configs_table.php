<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_configs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('integration_id')->unique();
            $table->uuid('establishment_id');
            // Credentials are stored encrypted via Laravel's encrypted:array cast.
            // The DB column stores ciphertext; the app decrypts on read.
            // NEVER return the raw value in an API response.
            $table->jsonb('credentials');          // encrypted JSON
            $table->jsonb('options')->nullable();  // non-sensitive config (mode, base_url, etc.)
            $table->timestamps();

            $table->foreign('integration_id')
                ->references('id')
                ->on('integrations')
                ->onDelete('cascade');

            $table->index(['establishment_id']);
        });

        DB::statement('ALTER TABLE integration_configs ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE integration_configs FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON integration_configs
                FOR ALL USING (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                );
        SQL);
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON integration_configs TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY tenant_isolation ON integration_configs');
        Schema::dropIfExists('integration_configs');
    }
};
