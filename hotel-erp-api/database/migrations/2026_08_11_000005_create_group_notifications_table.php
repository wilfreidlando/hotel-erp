<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SA-É2 (SA-11) — ADR-0035 : canal de notification propre au groupe,
 * distinct de `notifications` (M41, scopée établissement). Une
 * notification de processus groupe (validation/refus d'établissement,
 * futures alertes de quota) n'appartient à aucun établissement — la
 * rattacher à `notifications` obligerait soit à élargir sa policy RLS
 * au contexte groupe (fuite de toute l'activité d'exploitation des
 * établissements du groupe vers les rôles groupe), soit à lui prêter
 * un `establishment_id` arbitraire (mensonge de modélisation).
 *
 * Mêmes colonnes que `notifications`, `group_id` au lieu
 * d'`establishment_id`. Policy RLS calquée sur celle posée pour
 * `subscriptions` (2026_08_11_000002).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('user_id');
            $table->string('type', 64)->index();
            $table->string('title', 255);
            $table->text('body');
            $table->json('payload')->nullable();
            $table->string('severity', 16)->default('info');
            $table->string('route', 255)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            $table->index(['group_id', 'user_id', 'read_at']);
            $table->index(['group_id', 'created_at']);
        });

        DB::statement('ALTER TABLE group_notifications ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE group_notifications FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON group_notifications
            USING (
                group_id = current_setting('app.current_group_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
            WITH CHECK (
                group_id = current_setting('app.current_group_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('group_notifications');
    }
};
