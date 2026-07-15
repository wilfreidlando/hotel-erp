<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('sms_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('name');
            $table->string('trigger', 64); // reservation_created, check_in_reminder, checkout_notice, ...
            $table->text('content'); // SMS content, max 160 chars (will be chunked)
            $table->string('language', 10)->default('en');
            $table->string('status', 32)->default('active');
            $table->jsonb('variables')->nullable();
            $table->jsonb('conditions')->nullable();
            $table->boolean('is_default')->default(false);
            $table->jsonb('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->restrictOnDelete();
            $table->unique(['establishment_id', 'trigger', 'language'], 'sms_tpl_unique');
            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'trigger']);
        });

        DB::statement('ALTER TABLE sms_templates REPLICA IDENTITY FULL');
        DB::statement('ALTER TABLE sms_templates ENABLE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY sms_templates_tenant_isolation ON sms_templates
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS sms_templates_tenant_isolation ON sms_templates');
        DB::statement('ALTER TABLE sms_templates DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('sms_templates');
    }
};
