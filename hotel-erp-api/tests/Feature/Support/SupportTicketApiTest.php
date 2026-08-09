<?php

declare(strict_types=1);

namespace Tests\Feature\Support;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Support\Enums\SupportTicketStatus;
use App\Domain\Support\Events\SupportMessagePosted;
use App\Domain\Support\Events\SupportTicketOpened;
use App\Domain\Support\Events\SupportTicketStatusChanged;
use App\Domain\Support\Models\SupportTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Feature tests for the customer-facing support API (Sprint 6B-3
 * — POST /api/v1/establishment/support/tickets, GET, reply).
 */
final class SupportTicketApiTest extends TestCase
{
    use RefreshDatabase;

    private Group $group;
    private Establishment $establishment;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->group = Group::factory()->create(['name' => 'Sunrise Hospitality']);
        $this->establishment = Establishment::factory()->create([
            'group_id' => $this->group->id,
            'name' => 'Hôtel Sunrise Étoile',
        ]);
        $this->owner = User::factory()->create([
            'email' => 'owner@sunrise.example',
            'is_platform_admin' => false,
            'vendor_role' => null,
        ]);
    }

    // ─── Create ─────────────────────────────────────────────────────────────

    #[Test]
    public function authenticated_owner_can_open_a_ticket(): void
    {
        Event::fake();

        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/v1/establishment/support/tickets', [
                'establishment_id' => $this->establishment->id,
                'subject' => 'Impossible d\'ouvrir une réservation',
                'body' => "Bonjour, depuis ce matin je n'arrive plus à créer de réservation. Pouvez-vous m'aider ?",
                'category' => 'bug',
                'priority' => 'high',
            ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'id', 'subject', 'status', 'priority', 'category',
                    'messages' => [['id', 'body', 'author_kind']],
                ],
            ])
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.category', 'bug');

        $this->assertDatabaseHas('support_tickets', [
            'establishment_id' => $this->establishment->id,
            'created_by_user_id' => $this->owner->id,
            'subject' => 'Impossible d\'ouvrir une réservation',
            'status' => 'open',
        ]);

        Event::assertDispatched(SupportTicketOpened::class);
    }

    #[Test]
    public function create_validates_required_fields(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/v1/establishment/support/tickets', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['subject', 'body', 'category']);
    }

    #[Test]
    public function create_rejects_unknown_category(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/v1/establishment/support/tickets', [
                'establishment_id' => $this->establishment->id,
                'subject' => 'Test',
                'body' => 'Body long enough to pass validation here.',
                'category' => 'phantom',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['category']);
    }

    #[Test]
    public function unauthenticated_cannot_open_a_ticket(): void
    {
        $response = $this->postJson('/api/v1/establishment/support/tickets', [
            'subject' => 'Test',
            'body' => 'Body long enough to pass validation here.',
            'category' => 'bug',
        ]);

        $response->assertUnauthorized();
    }

    // ─── Reply (customer side) ────────────────────────────────────────────

    #[Test]
    public function owner_can_reply_to_their_own_ticket(): void
    {
        $ticket = SupportTicket::factory()->create([
            'establishment_id' => $this->establishment->id,
            'created_by_user_id' => $this->owner->id,
            'status' => SupportTicketStatus::IN_PROGRESS,
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/establishment/support/tickets/{$ticket->id}/messages", [
                'body' => 'Voici les logs en pièce jointe.',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.author_kind', 'customer');
    }

    #[Test]
    public function reply_on_closed_ticket_returns_409(): void
    {
        $ticket = SupportTicket::factory()->create([
            'establishment_id' => $this->establishment->id,
            'created_by_user_id' => $this->owner->id,
            'status' => SupportTicketStatus::CLOSED,
            'closed_at' => now(),
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/v1/establishment/support/tickets/{$ticket->id}/messages", [
                'body' => 'Encore une question...',
            ]);

        $response->assertStatus(409)
            ->assertJsonPath('errors.0.code', 'SUPPORT_TICKET_CLOSED');
    }
}
