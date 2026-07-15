<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Feature tests for the cross-cutting audit log (Module 0 — Audit).
 *
 * The audit log is wired by `App\Providers\DomainServiceProvider` via
 * the `AUDITED_MODELS` constant. Any model that uses the marker trait
 * `App\Support\Audit\ObservesAuditable` and is listed there gets its
 * `created` / `updated` / `deleted` / `restored` events persisted to
 * the `audit_logs` table by `App\Support\Audit\AuditTrailObserver`.
 *
 * Before the Phase 1C fix, `AUDITED_MODELS` was empty and the observer
 * was effectively a no-op for every domain model. These tests are the
 * regression guard: they prove that the observer is actually attached
 * to at least one model (we use `User`) and that the three main
 * lifecycle events each produce a row in `audit_logs`.
 *
 * RLS is bypassed at the test connection level by `Tests\TestCase::setUp()`
 * (`SET app.bypass_rls = 'true'`) and `tenancy.disabled = true` is bound
 * so the BelongsToTenant global scope stays a no-op. We do not set
 * `app.current_establishment_id` / `app.current_user_id` here on
 * purpose — the assertions are about the *event* being recorded, not
 * about the establishment/actor context being correctly populated.
 */
final class AuditObserverTest extends TestCase
{
    use RefreshDatabase;

    private const USER_MORPH_TYPE = 'App\\Domain\\Identity\\Models\\User';

    #[Test]
    public function creating_a_user_writes_a_created_audit_log(): void
    {
        $user = User::factory()->create([
            'email' => 'audit.create@example.com',
            'name' => 'Audit Create',
        ]);

        $this->assertDatabaseCount('audit_logs', 1);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'created',
            'auditable_type' => self::USER_MORPH_TYPE,
            'auditable_id' => $user->id,
        ]);
    }

    #[Test]
    public function updating_a_user_writes_an_updated_audit_log_with_diff(): void
    {
        $user = User::factory()->create([
            'email' => 'audit.update@example.com',
            'name' => 'Old Name',
        ]);

        $user->update(['name' => 'New Name']);

        $this->assertDatabaseCount('audit_logs', 2);

        $updated = DB::table('audit_logs')
            ->where('action', 'updated')
            ->where('auditable_type', self::USER_MORPH_TYPE)
            ->where('auditable_id', $user->id)
            ->first();

        $this->assertNotNull($updated, 'No "updated" audit log row was written for the user.');

        $newValues = json_decode((string) $updated->new_values, true, 512, JSON_THROW_ON_ERROR);
        $oldValues = json_decode((string) $updated->old_values, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('New Name', $newValues['name'] ?? null);
        $this->assertSame('Old Name', $oldValues['name'] ?? null);
    }

    #[Test]
    public function soft_deleting_a_user_writes_a_deleted_audit_log(): void
    {
        $user = User::factory()->create([
            'email' => 'audit.softdelete@example.com',
            'name' => 'Audit SoftDelete',
        ]);

        // Sanity check: User must use SoftDeletes, otherwise a plain
        // ->delete() would be a hard delete and the soft-delete contract
        // claim would be false. This guards against a future refactor
        // dropping the trait.
        $this->assertContains(
            SoftDeletes::class,
            class_uses_recursive(User::class),
            'User is expected to use Illuminate\\Database\\Eloquent\\SoftDeletes.',
        );

        $user->delete();

        // 1 created + 1 deleted (soft delete still fires the Eloquent
        // "deleted" event — that's what the observer hooks into).
        $this->assertDatabaseCount('audit_logs', 2);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'deleted',
            'auditable_type' => self::USER_MORPH_TYPE,
            'auditable_id' => $user->id,
        ]);
    }

    #[Test]
    public function force_deleting_a_user_also_writes_a_deleted_audit_log(): void
    {
        $user = User::factory()->create([
            'email' => 'audit.forcedelete@example.com',
            'name' => 'Audit ForceDelete',
        ]);

        $user->forceDelete();

        $this->assertDatabaseCount('audit_logs', 2);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'deleted',
            'auditable_type' => self::USER_MORPH_TYPE,
            'auditable_id' => $user->id,
        ]);
    }

    #[Test]
    public function a_no_op_update_does_not_write_an_audit_log(): void
    {
        $user = User::factory()->create([
            'email' => 'audit.noop@example.com',
            'name' => 'No-op',
        ]);

        // Re-saving without changing any attribute should not be
        // considered a real update by the observer (it filters on
        // array_diff_assoc of new vs original).
        $user->save();

        $this->assertDatabaseCount('audit_logs', 1);
    }
}
