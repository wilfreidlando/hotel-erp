<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pivot: a user belongs to one or more establishments. The pivot
 * stores the role and active flag for that specific establishment
 * membership. A user without any active membership is effectively
 * a platform admin (whose is_platform_admin=true on users).
 */
return new class extends Migration {

    public function up(): void
    {
        Schema::create('user_establishment', function (Blueprint $table) {
            $table->uuid('user_id');
            $table->uuid('establishment_id');
            $table->string('role', 32);                          // admin, director, receptionniste, ...
            $table->uuid('department_id')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();

            $table->primary(['user_id', 'establishment_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('establishment_id')->references('id')->on('establishments')->cascadeOnDelete();
            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            $table->index(['establishment_id', 'active']);
            $table->index(['user_id', 'active']);
        });

        DB::statement('ALTER TABLE user_establishment ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE user_establishment FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY user_establishment_tenant_isolation ON user_establishment
            USING (
                establishment_id = current_setting('app.current_establishment_id', true)::uuid
                OR current_setting('app.bypass_rls', true) = 'true'
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS user_establishment_tenant_isolation ON user_establishment');
        DB::statement('ALTER TABLE user_establishment DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('user_establishment');
    }
};
