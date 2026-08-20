<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HOTFIX Sprint B1 — add created_at / updated_at to room_status_history.
 *
 * The table was created without the Laravel timestamp columns but the
 * RoomStatusHistory model uses standard Eloquent timestamps
 * (created_at, updated_at) by default. Result: `ChangeRoomStatusAction`
 * crashes with "Undefined column created_at" the first time a status
 * transition is recorded.
 *
 * Per ADR-0007, the history is append-only — we never UPDATE rows,
 * so updated_at is effectively redundant but Laravel insists on
 * having it. We add nullable timestamps (no default) to match
 * Laravel's default schema for tables with `->timestamps()`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('room_status_history', function (Blueprint $table): void {
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('room_status_history', function (Blueprint $table): void {
            $table->dropColumn(['created_at', 'updated_at']);
        });
    }
};
