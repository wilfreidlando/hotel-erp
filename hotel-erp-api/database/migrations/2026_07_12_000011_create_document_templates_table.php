<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('document_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('name');
            $table->string('type', 64); // invoice, receipt, contract, police_form, cancellation, ...
            $table->string('language', 10)->default('en');
            $table->text('content'); // HTML or structured JSON content
            $table->string('format', 16)->default('html'); // html, pdf, json
            $table->boolean('is_default')->default(false);
            $table->string('status', 32)->default('active');
            $table->jsonb('variables')->nullable(); // available template variables
            $table->jsonb('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')->references('id')->on('establishments')->restrictOnDelete();
            $table->unique(['establishment_id', 'type', 'language'], 'doc_tpl_unique');
            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'type']);
        });

        DB::statement('ALTER TABLE document_templates REPLICA IDENTITY FULL');
        DB::statement('ALTER TABLE document_templates ENABLE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY document_templates_tenant_isolation ON document_templates
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS document_templates_tenant_isolation ON document_templates');
        DB::statement('ALTER TABLE document_templates DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('document_templates');
    }
};
