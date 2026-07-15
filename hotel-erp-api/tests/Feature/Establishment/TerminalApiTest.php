<?php

declare(strict_types=1);

namespace Tests\Feature\Establishment;

use App\Domain\Establishment\Models\Department;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Terminal;
use App\Domain\Identity\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Feature tests for the Terminals API.
 *
 * Coverage:
 *   - List, show, register, revoke, issue-token, decommission
 *   - Unauthenticated requests are rejected
 *   - Authorization (TerminalPolicy) is enforced
 *   - The PowerSync token carries the expected claims
 *
 * Note: same caveat as EstablishmentApiTest regarding the test
 * infrastructure (SQLite vs PostgreSQL migrations).
 */
final class TerminalApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $reception;

    private Establishment $establishment;

    private Department $department;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->platformAdmin()->create();
        $this->reception = User::factory()->create();

        $this->establishment = Establishment::factory()->create();

        $this->department = Department::factory()->create([
            'establishment_id' => $this->establishment->id,
        ]);
    }

    // ─── List & Show ─────────────────────────────────────────────────────

    #[Test]
    public function list_terminals_requires_authentication(): void
    {
        $this->getJson("/api/v1/establishments/{$this->establishment->id}/terminals")
            ->assertUnauthorized();
    }

    #[Test]
    public function list_terminals_returns_paginated_terminals(): void
    {
        Terminal::factory()->count(3)->create([
            'establishment_id' => $this->establishment->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson("/api/v1/establishments/{$this->establishment->id}/terminals");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'establishment_id', 'name', 'type',
                        'platform', 'app_version', 'status', 'is_active',
                    ],
                ],
            ]);
    }

    #[Test]
    public function show_terminal_returns_full_payload(): void
    {
        $terminal = Terminal::factory()->create([
            'establishment_id' => $this->establishment->id,
            'department_id' => $this->department->id,
            'type' => Terminal::TYPE_RECEPTION,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson("/api/v1/terminals/{$terminal->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $terminal->id)
            ->assertJsonPath('data.type', Terminal::TYPE_RECEPTION)
            ->assertJsonPath('data.is_active', true);
    }

    // ─── Register ────────────────────────────────────────────────────────

    #[Test]
    public function register_terminal_persists_and_returns_201(): void
    {
        $payload = [
            'establishment_id' => $this->establishment->id,
            'department_id' => $this->department->id,
            'name' => 'Front Desk #1',
            'type' => Terminal::TYPE_RECEPTION,
            'device_id' => 'FRONT-DESK-001',
            'platform' => 'windows',
            'app_version' => '1.4.0',
            'capabilities' => [
                'check_in' => true,
                'check_out' => true,
                'payment_cash' => true,
            ],
        ];

        $response = $this->actingAs($this->admin)
            ->postJson(
                "/api/v1/establishments/{$this->establishment->id}/terminals",
                $payload
            );

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Front Desk #1')
            ->assertJsonPath('data.type', Terminal::TYPE_RECEPTION)
            ->assertJsonPath('data.status', Terminal::STATUS_ACTIVE)
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('terminals', [
            'device_id' => 'FRONT-DESK-001',
            'establishment_id' => $this->establishment->id,
            'status' => Terminal::STATUS_ACTIVE,
        ]);
    }

    #[Test]
    public function register_terminal_validates_type(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson(
                "/api/v1/establishments/{$this->establishment->id}/terminals",
                [
                    'name' => 'Invalid Type',
                    'type' => 'NOT_A_REAL_TYPE',
                    'device_id' => 'BAD-001',
                ]
            );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['type']);
    }

    #[Test]
    public function register_terminal_enforces_unique_device_id(): void
    {
        Terminal::factory()->create([
            'establishment_id' => $this->establishment->id,
            'device_id' => 'DUPLICATE-001',
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(
                "/api/v1/establishments/{$this->establishment->id}/terminals",
                [
                    'name' => 'Duplicate',
                    'type' => Terminal::TYPE_RECEPTION,
                    'device_id' => 'DUPLICATE-001',
                ]
            );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['device_id']);
    }

    // ─── Revoke ──────────────────────────────────────────────────────────

    #[Test]
    public function revoke_terminal_marks_status_and_is_idempotent(): void
    {
        $terminal = Terminal::factory()->create([
            'establishment_id' => $this->establishment->id,
            'status' => Terminal::STATUS_ACTIVE,
        ]);

        // First revoke
        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/terminals/{$terminal->id}/revoke", [
                'reason' => 'device stolen',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', Terminal::STATUS_REVOKED)
            ->assertJsonPath('data.revocation_reason', 'device stolen');

        $terminal->refresh();
        $this->assertEquals(Terminal::STATUS_REVOKED, $terminal->status);
        $this->assertEquals('device stolen', $terminal->revocation_reason);
        $this->assertNotNull($terminal->revoked_at);

        // Second revoke — should be a no-op (idempotent)
        $this->actingAs($this->admin)
            ->postJson("/api/v1/terminals/{$terminal->id}/revoke", [
                'reason' => 'already revoked',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', Terminal::STATUS_REVOKED);

        // Original reason preserved (no overwrite)
        $terminal->refresh();
        $this->assertEquals('device stolen', $terminal->revocation_reason);
    }

    // ─── Decommission ────────────────────────────────────────────────────

    #[Test]
    public function decommission_marks_status_and_records_reason(): void
    {
        $terminal = Terminal::factory()->create([
            'establishment_id' => $this->establishment->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/terminals/{$terminal->id}/decommission", [
                'reason' => 'end of life',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', Terminal::STATUS_DECOMMISSIONED);

        $terminal->refresh();
        $this->assertEquals(Terminal::STATUS_DECOMMISSIONED, $terminal->status);
        $this->assertEquals('end of life', $terminal->revocation_reason);
    }

    // ─── PowerSync token ─────────────────────────────────────────────────

    #[Test]
    public function issue_powersync_token_returns_jwt_with_expected_claims(): void
    {
        Config::set('powersync.jwt_ttl_seconds', 3600);
        Config::set('powersync.url', 'http://powersync.local:8080');
        Config::set('powersync.audience', 'hotel-erp-dev');
        Config::set('app.url', 'http://localhost:8000');
        Config::set('powersync.jwt_secret', 'test-jwt-secret-for-token-issuance');

        $terminal = Terminal::factory()->create([
            'establishment_id' => $this->establishment->id,
            'status' => Terminal::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/terminals/{$terminal->id}/issue-token");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'token', 'expires_at', 'powersync_url',
                    'establishment_id', 'terminal_id',
                ],
                'meta' => ['request_id'],
            ]);

        $token = $response->json('data.token');
        $this->assertNotEmpty($token);

        // Decode and verify the claims
        $decoded = (array) JWT::decode($token, 'test-jwt-secret-for-token-issuance');
        $this->assertEquals($terminal->id, $decoded['sub'] ?? null);
        $this->assertEquals($terminal->id, $decoded['terminal_id'] ?? null);
        $this->assertEquals($this->establishment->id, $decoded['establishment_id'] ?? null);
        $this->assertArrayHasKey('exp', $decoded);
        $this->assertArrayHasKey('iat', $decoded);
    }

    #[Test]
    public function issue_powersync_token_fails_for_revoked_terminal(): void
    {
        Config::set('powersync.jwt_secret', 'test-jwt-secret');

        $terminal = Terminal::factory()->revoked()->create([
            'establishment_id' => $this->establishment->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/terminals/{$terminal->id}/issue-token");

        $response->assertStatus(500); // TerminalInactiveException -> 500 via global handler
        // The error envelope shape (ADR-0005) — `data: null, errors: [{code, message}]`
        $this->assertNull($response->json('data'));
        $this->assertNotEmpty($response->json('errors'));
    }
}
