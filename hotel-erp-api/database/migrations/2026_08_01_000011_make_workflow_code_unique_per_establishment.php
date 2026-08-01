<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workflow_definitions', function (Blueprint $table): void {
            // HOTFIX-CHECKLIST Sprint HF1ter CONF-T7:
            // Replace global UNIQUE on `code` with a composite
            // (establishment_id, code) so two tenants can each have
            // their own `WF_REFUND` workflow without colliding.
            $table->dropUnique(['code']);
            $table->unique(['establishment_id', 'code'], 'workflow_definitions_establishment_code_unique');
        });
    }

    public function down(): void
    {
        Schema::table('workflow_definitions', function (Blueprint $table): void {
            $table->dropUnique('workflow_definitions_establishment_code_unique');
            $table->unique(['code']);
        });
    }
};
