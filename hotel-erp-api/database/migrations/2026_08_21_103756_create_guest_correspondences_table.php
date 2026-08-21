<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_correspondences', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('guest_id');
            $table->uuid('establishment_id');
            $table->timestamps();

            $table->foreign('group_id')
                ->references('id')->on('groups')
                ->cascadeOnDelete();
            $table->foreign('guest_id')
                ->references('id')->on('guests')
                ->cascadeOnDelete();
            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();

            $table->unique(['group_id', 'guest_id', 'establishment_id'], 'guest_correspondences_unique');
            $table->index(['group_id', 'guest_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_correspondences');
    }
};
