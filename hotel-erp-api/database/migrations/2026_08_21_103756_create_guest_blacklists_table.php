<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_blacklists', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('guest_id');
            $table->uuid('establishment_id');
            $table->string('reason');
            $table->uuid('created_by');
            $table->timestamps();

            $table->foreign('guest_id')
                ->references('id')->on('guests')
                ->cascadeOnDelete();
            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('created_by')
                ->references('id')->on('users')
                ->cascadeOnDelete();

            $table->unique(['guest_id', 'establishment_id'], 'guest_blacklists_unique');
            $table->index(['establishment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_blacklists');
    }
};
