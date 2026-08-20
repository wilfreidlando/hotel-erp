<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint C5 — add confidence_score to guest_preferences (M25).
 *
 * The original migration declared the column `origin` (DECLARED |
 * OBSERVED | INFERRED) but no numeric confidence. {@see RecordGuestPreferenceAction}
 * uses the score to disambiguate stale inferred preferences from fresh
 * guest-declared ones. Default 1.0 — backwards compatible.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guest_preferences', function (Blueprint $table): void {
            $table->decimal('confidence_score', 5, 4)
                ->default(1.0)
                ->after('origin');
            $table->index(['guest_id', 'confidence_score']);
        });
    }

    public function down(): void
    {
        Schema::table('guest_preferences', function (Blueprint $table): void {
            $table->dropIndex(['guest_id', 'confidence_score']);
            $table->dropColumn('confidence_score');
        });
    }
};
