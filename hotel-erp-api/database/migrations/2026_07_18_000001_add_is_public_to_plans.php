<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the `is_public` flag to the `plans` table (Sprint 6B-1).
 *
 * The original plans migration (Module 7) doesn't carry the
 * column, but the PlanController::index and the public-facing
 * landing page filter on it to distinguish "plans a prospect can
 * see and subscribe to" (`is_public = true`) from "internal /
 * negotiated / private plans" (the Enterprise deal-by-deal SKUs
 * that the vendor team creates under /platform/plans).
 *
 * Default: `true` so every existing plan becomes public after
 * the migration (preserves the public landing experience).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->boolean('is_public')
                ->default(true)
                ->after('status');
            $table->index('is_public');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropIndex(['is_public']);
            $table->dropColumn('is_public');
        });
    }
};
