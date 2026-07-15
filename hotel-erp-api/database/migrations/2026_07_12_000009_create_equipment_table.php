<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Equipment items (housekeeping, electronics, other) that can be
 * attached to room categories via the pivot table.
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('name', 128);
            $table->string('category', 32)->default('other'); // housekeeping, electronics, other
            $table->string('icon', 64)->nullable();             // icon name / class
            $table->timestamps();

            $table->index('category');
            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
