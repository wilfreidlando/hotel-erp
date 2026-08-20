<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the `sort_order` column to the `plans` table.
 *
 * Used by the public landing / pricing section to order the 3
 * visible plans (Starter → Professional → Enterprise) and by
 * the PlatformSeeder to set their display priority.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->unsignedSmallInteger('sort_order')
                ->default(100)
                ->after('is_public');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn('sort_order');
        });
    }
};
