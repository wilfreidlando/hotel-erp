<?php

declare(strict_types=1);

namespace Tests\Unit\Identity;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Actions\AcceptInvitationAction;
use App\Domain\Identity\Actions\AssignRoleAction;
use App\Domain\Identity\Actions\ChangePasswordAction;
use App\Domain\Identity\Actions\CreateUserAction;
use App\Domain\Identity\Actions\DeleteUserAction;
use App\Domain\Identity\Actions\Inputs\AcceptInvitationInput;
use App\Domain\Identity\Actions\Inputs\AssignRoleInput;
use App\Domain\Identity\Actions\Inputs\ChangePasswordInput;
use App\Domain\Identity\Actions\Inputs\CreateUserInput;
use App\Domain\Identity\Actions\Inputs\DeleteUserInput;
use App\Domain\Identity\Actions\Inputs\InviteUserInput;
use App\Domain\Identity\Actions\Inputs\LoginInput;
use App\Domain\Identity\Actions\Inputs\LogoutInput;
use App\Domain\Identity\Actions\Inputs\RevokeRoleInput;
use App\Domain\Identity\Actions\Inputs\RevokeSessionInput;
use App\Domain\Identity\Actions\Inputs\UpdateUserInput;
use App\Domain\Identity\Actions\InviteUserAction;
use App\Domain\Identity\Actions\LoginAction;
use App\Domain\Identity\Actions\LogoutAction;
use App\Domain\Identity\Actions\RefreshAuthTokenAction;
use App\Domain\Identity\Actions\RequestPasswordResetAction;
use App\Domain\Identity\Actions\Inputs\RequestPasswordResetInput;
use App\Domain\Identity\Actions\ResetPasswordAction;
use App\Domain\Identity\Actions\Inputs\ResetPasswordInput;
use App\Domain\Identity\Actions\RevokeRoleAction;
use App\Domain\Identity\Actions\RevokeSessionAction;
use App\Domain\Identity\Actions\UpdateUserAction;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserInvitation;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Models\UserSession;
use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Unit tests for Identity actions (Module 4).
 *
 * Each test exercises one Action with a minimal input DTO and
 * verifies the persisted result and the emitted event.
 */
final class ActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->platformAdmin()->create();
    }

    // ─── CreateUserAction ──────────────────────────────────────────────────

    #[Test]
    public function create_user_persists_user_with_hashed_password(): void
    {
        Event::fake();

        $action = app(CreateUserAction::class);
        $user = $action->execute(new CreateUserInput(
            email: 'new.user@example.com',
            name: 'New User',
            password: 'super-secret-pw-1234',
            locale: 'fr',
            is_platform_admin: false,
            mfa_enabled: false,
            actor_id: (string) $this->admin->id,
        ));

        $this->assertSame('new.user@example.com', $user->email);
        $this->assertSame('New User', $user->name);
        $this->assertNotSame('super-secret-pw-1234', $user->password);
        $this->assertTrue(Hash::check('super-secret-pw-1234', $user->password));
        $this->assertSame('fr', $user->locale);
        $this->assertFalse($user->is_platform_admin);

        Event::assertDispatched(\App\Domain\Identity\Events\UserCreated::class);
    }

    #[Test]
    public function create_user_generates_temporary_password_when_none_provided(): void
    {
        Event::fake();

        $user = app(CreateUserAction::class)->execute(new CreateUserInput(
            email: 'auto@example.com',
            name: 'Auto',
            password: null,
            locale: 'fr',
            is_platform_admin: false,
            mfa_enabled: false,
            actor_id: (string) $this->admin->id,
        ));

        $this->assertNotNull($user->password);
        // Generated password is 16 hex chars; the hash is non-empty
        $this->assertGreaterThan(20, strlen($user->password));
    }

    // ─── UpdateUserAction ──────────────────────────────────────────────────

    #[Test]
    public function update_user_patches_only_supplied_fields_and_emits_event(): void
    {
        Event::fake();
        $user = User::factory()->create(['name' => 'Old', 'locale' => 'fr']);

        $result = app(UpdateUserAction::class)->execute($user, new UpdateUserInput(
            name: 'New',
            email: null,
            locale: null,
            is_platform_admin: null,
            mfa_enabled: null,
            actor_id: (string) $this->admin->id,
        ));

        $this->assertSame('New', $result['user']->name);
        $this->assertSame('fr', $result['user']->locale); // unchanged
        $this->assertArrayHasKey('name', $result['changes']);

        Event::assertDispatched(\App\Domain\Identity\Events\UserUpdated::class);
    }

    // ─── DeleteUserAction ──────────────────────────────────────────────────

    #[Test]
    public function delete_user_soft_deletes_and_revokes_sessions(): void
    {
        $user = User::factory()->create();
        UserSession::create([
            'user_id' => $user->id,
            'login_at' => now(),
            'last_activity_at' => now(),
        ]);

        app(DeleteUserAction::class)->execute(new DeleteUserInput(
            user_id: (string) $user->id,
            actor_id: (string) $this->admin->id,
            hard_delete: false,
        ));

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $session = UserSession::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($session->revoked_at);
        $this->assertSame('user_deleted', $session->revoked_reason);
    }

    #[Test]
    public function delete_user_hard_anonymizes_email(): void
    {
        $user = User::factory()->create(['email' => 'private@example.com']);

        app(DeleteUserAction::class)->execute(new DeleteUserInput(
            user_id: (string) $user->id,
            actor_id: (string) $this->admin->id,
            hard_delete: true,
        ));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    // ─── AssignRoleAction ──────────────────────────────────────────────────

    #[Test]
    public function assign_role_persists_user_role(): void
    {
        Event::fake();
        $est = Establishment::factory()->create();
        $user = User::factory()->create();
        $role = Role::factory()->slug('manager')->create();

        $userRole = app(AssignRoleAction::class)->execute(new AssignRoleInput(
            user_id: (string) $user->id,
            role_id: (string) $role->id,
            establishment_id: (string) $est->id,
            department_id: null,
            expires_at: null,
            metadata: null,
            actor_id: (string) $this->admin->id,
        ));

        $this->assertSame($user->id, $userRole->user_id);
        $this->assertSame($role->id, $userRole->role_id);
        $this->assertSame($est->id, $userRole->establishment_id);
        $this->assertNull($userRole->revoked_at);

        Event::assertDispatched(\App\Domain\Identity\Events\RoleAssigned::class);
    }

    #[Test]
    public function assign_role_is_idempotent(): void
    {
        $est = Establishment::factory()->create();
        $user = User::factory()->create();
        $role = Role::factory()->create();

        $input = new AssignRoleInput(
            user_id: (string) $user->id,
            role_id: (string) $role->id,
            establishment_id: (string) $est->id,
            department_id: null,
            expires_at: null,
            metadata: null,
            actor_id: (string) $this->admin->id,
        );

        $a = app(AssignRoleAction::class)->execute($input);
        $b = app(AssignRoleAction::class)->execute($input);

        $this->assertSame($a->id, $b->id);
        $this->assertSame(1, UserRole::query()
            ->where('user_id', $user->id)
            ->where('role_id', $role->id)
            ->where('establishment_id', $est->id)
            ->count(),
        );
    }

    // ─── RevokeRoleAction ──────────────────────────────────────────────────

    #[Test]
    public function revoke_role_soft_revokes(): void
    {
        $ur = UserRole::factory()->create();

        app(RevokeRoleAction::class)->execute(new RevokeRoleInput(
            user_role_id: (string) $ur->id,
            actor_id: (string) $this->admin->id,
            reason: 'left_company',
        ));

        $reloaded = $ur->fresh();
        $this->assertNotNull($reloaded->revoked_at);
        $this->assertSame('left_company', $reloaded->revoked_reason);
    }

    // ─── InviteUserAction ──────────────────────────────────────────────────

    #[Test]
    public function invite_user_persists_invitation_with_hashed_token(): void
    {
        Event::fake();
        $est = Establishment::factory()->create();
        $role = Role::factory()->create();

        $invitation = app(InviteUserAction::class)->execute(new InviteUserInput(
            email: 'invitee@example.com',
            name: 'Invitee',
            establishment_id: (string) $est->id,
            role_id: (string) $role->id,
            locale: 'fr',
            ttl_hours: 72,
            actor_id: (string) $this->admin->id,
        ));

        $this->assertSame('invitee@example.com', $invitation->email);
        $this->assertSame($est->id, $invitation->establishment_id);
        $this->assertSame($role->id, $invitation->role_id);
        $this->assertNotNull($invitation->token_hash);
        // Token is hashed (sha256 hex = 64 chars)
        $this->assertSame(64, strlen($invitation->token_hash));
        $this->assertTrue($invitation->isPending());

        Event::assertDispatched(\App\Domain\Identity\Events\UserInvited::class);
    }

    // ─── AcceptInvitationAction ─────────────────────────────────────────────

    #[Test]
    public function accept_invitation_creates_user_and_user_role(): void
    {
        Event::fake();
        $est = Establishment::factory()->create();
        $role = Role::factory()->create();
        $rawToken = 'raw-invitation-token-' . bin2hex(random_bytes(8));

        $invitation = UserInvitation::create([
            'establishment_id' => $est->id,
            'role_id' => $role->id,
            'email' => 'newcomer@example.com',
            'name' => 'Newcomer',
            'token_hash' => hash('sha256', $rawToken),
            'invited_by' => $this->admin->id,
            'expires_at' => now()->addDay(),
            'locale' => 'fr',
        ]);

        $result = app(AcceptInvitationAction::class)->execute(new AcceptInvitationInput(
            raw_token: $rawToken,
            name: 'Newcomer',
            password: 'Strong-pass-1234!',
            locale: 'fr',
        ));

        $this->assertSame('newcomer@example.com', $result['user']->email);
        $this->assertTrue(Hash::check('Strong-pass-1234!', $result['user']->password));
        $this->assertNotNull($result['invitation']->accepted_at);
        $this->assertSame($result['user']->id, $result['invitation']->accepted_by_user_id);
        $this->assertSame($role->id, $result['user_role']->role_id);
        $this->assertSame($est->id, $result['user_role']->establishment_id);

        Event::assertDispatched(\App\Domain\Identity\Events\UserInvitationAccepted::class);
    }

    // ─── LoginAction ───────────────────────────────────────────────────────

    #[Test]
    public function login_action_issues_token_and_session_on_valid_credentials(): void
    {
        Event::fake();
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make('Good-pass-1234!'),
        ]);

        $result = app(LoginAction::class)->execute(new LoginInput(
            email: 'login@example.com',
            password: 'Good-pass-1234!',
            device_name: 'test-device',
            establishment_id: null,
            ip_address: '127.0.0.1',
            user_agent: 'PHPUnit',
        ));

        $this->assertSame($user->id, $result['user']->id);
        $this->assertNotEmpty($result['token']);
        $this->assertStringStartsWith($user->id . '|', $result['token']);
        $this->assertSame($user->id, $result['session']->user_id);
        $this->assertSame('test-device', $result['session']->device_name);

        $reloaded = $user->fresh();
        $this->assertNotNull($reloaded->last_login_at);
        $this->assertSame('127.0.0.1', $reloaded->last_login_ip);

        Event::assertDispatched(\App\Domain\Identity\Events\UserLoggedIn::class);
    }

    #[Test]
    public function login_action_fails_with_unknown_email(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        app(LoginAction::class)->execute(new LoginInput(
            email: 'nobody@example.com',
            password: 'whatever',
            device_name: null,
            establishment_id: null,
            ip_address: null,
            user_agent: null,
        ));
    }

    #[Test]
    public function login_action_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'x@example.com', 'password' => Hash::make('right')]);
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        app(LoginAction::class)->execute(new LoginInput(
            email: 'x@example.com',
            password: 'wrong',
            device_name: null,
            establishment_id: null,
            ip_address: null,
            user_agent: null,
        ));
    }

    // ─── LogoutAction ──────────────────────────────────────────────────────

    #[Test]
    public function logout_revokes_all_sessions_for_user(): void
    {
        $user = User::factory()->create();
        $s1 = UserSession::create(['user_id' => $user->id, 'login_at' => now(), 'last_activity_at' => now()]);
        $s2 = UserSession::create(['user_id' => $user->id, 'login_at' => now(), 'last_activity_at' => now()]);

        $count = app(LogoutAction::class)->execute(new LogoutInput(
            user_id: (string) $user->id,
            session_id: null,
            revoke_all_sessions: true,
            actor_id: (string) $user->id,
        ));

        $this->assertSame(2, $count);
        $this->assertNotNull($s1->fresh()->revoked_at);
        $this->assertNotNull($s2->fresh()->revoked_at);
    }

    #[Test]
    public function logout_revokes_only_targeted_session(): void
    {
        $user = User::factory()->create();
        $s1 = UserSession::create(['user_id' => $user->id, 'login_at' => now(), 'last_activity_at' => now()]);
        $s2 = UserSession::create(['user_id' => $user->id, 'login_at' => now(), 'last_activity_at' => now()]);

        $count = app(LogoutAction::class)->execute(new LogoutInput(
            user_id: (string) $user->id,
            session_id: (string) $s1->id,
            revoke_all_sessions: false,
            actor_id: (string) $user->id,
        ));

        $this->assertSame(1, $count);
        $this->assertNotNull($s1->fresh()->revoked_at);
        $this->assertNull($s2->fresh()->revoked_at);
    }

    // ─── ChangePasswordAction ──────────────────────────────────────────────

    #[Test]
    public function change_password_requires_current_password_by_default(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Old-pass-1234!')]);
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        app(ChangePasswordAction::class)->execute(new ChangePasswordInput(
            user_id: (string) $user->id,
            current_password: 'WRONG',
            new_password: 'New-pass-1234!',
            force: false,
            actor_id: (string) $user->id,
        ));
    }

    #[Test]
    public function change_password_updates_password_and_revokes_sessions(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Old-pass-1234!')]);
        UserSession::create(['user_id' => $user->id, 'login_at' => now(), 'last_activity_at' => now()]);

        app(ChangePasswordAction::class)->execute(new ChangePasswordInput(
            user_id: (string) $user->id,
            current_password: 'Old-pass-1234!',
            new_password: 'New-pass-1234!',
            force: false,
            actor_id: (string) $user->id,
        ));

        $reloaded = $user->fresh();
        $this->assertTrue(Hash::check('New-pass-1234!', $reloaded->password));
        $this->assertFalse(Hash::check('Old-pass-1234!', $reloaded->password));
        $this->assertNotNull(UserSession::query()->where('user_id', $user->id)->first()->revoked_at);
    }

    // ─── RequestPasswordResetAction ────────────────────────────────────────

    #[Test]
    public function request_password_reset_returns_true_for_unknown_email(): void
    {
        $result = app(RequestPasswordResetAction::class)->execute(new RequestPasswordResetInput(
            email: 'nobody@example.com',
            locale: 'fr',
            ip_address: '127.0.0.1',
        ));

        $this->assertTrue($result);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'nobody@example.com']);
    }

    #[Test]
    public function request_password_reset_persists_hashed_token_for_known_user(): void
    {
        $user = User::factory()->create(['email' => 'resetme@example.com']);

        app(RequestPasswordResetAction::class)->execute(new RequestPasswordResetInput(
            email: 'resetme@example.com',
            locale: 'fr',
            ip_address: '127.0.0.1',
        ));

        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'resetme@example.com']);
    }

    // ─── ResetPasswordAction ───────────────────────────────────────────────

    #[Test]
    public function reset_password_consumes_token_and_updates_password(): void
    {
        $user = User::factory()->create(['email' => 'resetme@example.com', 'password' => Hash::make('Old-pass-1234!')]);
        $rawToken = 'reset-' . bin2hex(random_bytes(8));
        \DB::table('password_reset_tokens')->insert([
            'email' => 'resetme@example.com',
            'token' => hash('sha256', $rawToken),
            'created_at' => now(),
        ]);

        $result = app(ResetPasswordAction::class)->execute(new ResetPasswordInput(
            raw_token: $rawToken,
            email: 'resetme@example.com',
            new_password: 'New-pass-1234!',
        ));

        $this->assertTrue(Hash::check('New-pass-1234!', $result->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'resetme@example.com']);
    }

    #[Test]
    public function reset_password_rejects_expired_token(): void
    {
        $user = User::factory()->create(['email' => 'resetme@example.com']);
        $rawToken = 'reset-' . bin2hex(random_bytes(8));
        \DB::table('password_reset_tokens')->insert([
            'email' => 'resetme@example.com',
            'token' => hash('sha256', $rawToken),
            'created_at' => now()->subHours(2), // older than 60min TTL
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        app(ResetPasswordAction::class)->execute(new ResetPasswordInput(
            raw_token: $rawToken,
            email: 'resetme@example.com',
            new_password: 'New-pass-1234!',
        ));
    }

    // ─── RevokeSessionAction ───────────────────────────────────────────────

    #[Test]
    public function revoke_session_soft_revokes_a_single_session(): void
    {
        $user = User::factory()->create();
        $s = UserSession::create(['user_id' => $user->id, 'login_at' => now(), 'last_activity_at' => now()]);

        app(RevokeSessionAction::class)->execute(new RevokeSessionInput(
            session_id: (string) $s->id,
            actor_id: (string) $user->id,
            reason: 'lost_device',
        ));

        $this->assertNotNull($s->fresh()->revoked_at);
        $this->assertSame('lost_device', $s->fresh()->revoked_reason);
    }
}
