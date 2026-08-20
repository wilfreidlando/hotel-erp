<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Maintenance;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Support\Lamport\LamportClock;
use Illuminate\Contracts\Redis\Connection as RedisConnection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 5, Lot 5 — preuve de bout en bout de la remontée
 * Maintenance (M16-É5, M16-É6).
 *
 * `MaintenanceClient` (en ligne, back-office réel) et
 * `PowerSyncMaintenanceRepository` (hors-ligne) ciblaient tous deux
 * `/maintenance-tickets/*` — une route legacy sans
 * `ScopeToCurrentEstablishment`, documentée comme telle par
 * `routes/api.php` lui-même. `TenantScope` refuse alors toute
 * lecture/écriture (échec systématique, jamais une fuite) : le
 * module entier était inopérant, en ligne comme hors-ligne, avant ce
 * lot — jamais couvert par un test HTTP jusqu'ici (le fichier
 * pré-existant `MaintenanceTicketApiTest` appelle les Actions
 * directement, sans jamais passer par une route).
 */
final class MaintenanceSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Establishment $est;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement("SET app.bypass_rls = 'true'");

        $group = Group::factory()->create();
        $this->est = Establishment::factory()->create(['group_id' => $group->id]);
        $this->user = User::factory()->create();

        $plan = Plan::create([
            'code' => 'test-plan-' . substr((string) $this->est->id, 0, 8),
            'name' => 'Plan de test',
            'status' => Plan::STATUS_ACTIVE,
            'billing_period' => Plan::PERIOD_MONTHLY,
            'price' => 65_000,
            'currency' => 'XAF',
            'included_notifications_per_period' => 0,
            'included_storage_bytes' => 0,
            'included_users' => 10,
            'included_establishments' => 10,
            'overage_policy' => Plan::OVERAGE_BLOCK,
            'overage_unit_price' => 0,
            'features' => [],
            'trial_days' => 0,
        ]);
        Subscription::withoutGroupScope()->create([
            'plan_id' => $plan->id,
            'group_id' => $group->id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_starts_at' => now(),
            'current_period_ends_at' => now()->addMonth(),
        ]);

        DB::table('user_establishment')->insert([
            'user_id' => $this->user->id,
            'establishment_id' => $this->est->id,
            'role' => 'maintenance_agent',
            'active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->room = Room::factory()->create([
            'establishment_id' => $this->est->id,
            'status' => RoomStatus::VACANT_CLEAN->value,
            'updated_at' => now()->subMinute(),
        ]);

        // Même correctif que MaintenanceTicketApiTest — `LamportClock`
        // est `final`, Mockery ne peut plus la remplacer par
        // substitution de type. Vraie instance adossée à un
        // redis/db factices, compteur démarré au-delà de 1.
        $counter = 1000;
        $redis = Mockery::mock(RedisConnection::class);
        $redis->shouldReceive('incr')->andReturnUsing(static function () use (&$counter): int {
            return ++$counter;
        });
        $redis->shouldReceive('get')->andReturnNull();
        $redis->shouldReceive('set')->andReturnNull();
        $redis->shouldReceive('incrby')->andReturnUsing(static function (string $key, int $by) use (&$counter): int {
            $counter += $by;
            return $counter;
        });
        $db = Mockery::mock(ConnectionInterface::class);
        $this->app->instance(LamportClock::class, new LamportClock('test-lamport', $db, $redis));
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[Test]
    public function open_ticket_avec_un_id_client_rejoue_ne_cree_pas_un_second_ticket(): void
    {
        $ticketId = (string) Str::uuid();
        $payload = [
            'room_id' => $this->room->id,
            'title' => 'Fuite robinet',
            'description' => 'Le robinet fuit en continu.',
            'priority' => 'NORMAL',
            'is_critical' => false,
            'id' => $ticketId,
            'idempotency_key' => (string) Str::uuid(),
        ];

        $first = $this->actingAs($this->user)->postJson('/api/v1/establishment/maintenance-tickets', $payload);
        $first->assertCreated();
        $this->assertSame($ticketId, $first->json('data.id'));

        // Rejeu — coupure simulée après un ACK jamais reçu par le
        // terminal.
        $second = $this->actingAs($this->user)->postJson('/api/v1/establishment/maintenance-tickets', $payload);
        $second->assertCreated();
        $this->assertSame($ticketId, $second->json('data.id'));

        $this->assertSame(1, MaintenanceTicket::query()->where('id', $ticketId)->count());
    }

    #[Test]
    public function deux_signalements_distincts_du_meme_incident_restent_deux_faits(): void
    {
        // M16-4 — deux signalements sont deux faits, pas un conflit.
        // Contrairement au test précédent : aucun id/clé partagé.
        $payload = [
            'room_id' => $this->room->id,
            'title' => 'Fuite robinet',
            'description' => 'Le robinet fuit en continu.',
            'priority' => 'NORMAL',
            'is_critical' => false,
        ];

        $this->actingAs($this->user)->postJson('/api/v1/establishment/maintenance-tickets', $payload)->assertCreated();
        $this->actingAs($this->user)->postJson('/api/v1/establishment/maintenance-tickets', $payload)->assertCreated();

        $this->assertSame(2, MaintenanceTicket::query()->where('room_id', $this->room->id)->count());
    }

    #[Test]
    public function open_ticket_critique_bloque_la_chambre_et_exige_une_date_de_retour(): void
    {
        $response = $this->actingAs($this->user)->postJson('/api/v1/establishment/maintenance-tickets', [
            'room_id' => $this->room->id,
            'title' => 'Fuite critique',
            'description' => 'Dégât des eaux non confiné.',
            'priority' => 'URGENT',
            'is_critical' => true,
        ]);

        $response->assertStatus(422)->assertJsonPath('errors.0.field', 'expected_return_date');

        $withDate = $this->actingAs($this->user)->postJson('/api/v1/establishment/maintenance-tickets', [
            'room_id' => $this->room->id,
            'title' => 'Fuite critique',
            'description' => 'Dégât des eaux non confiné.',
            'priority' => 'URGENT',
            'is_critical' => true,
            'expected_return_date' => now()->addDay()->toDateString(),
        ]);
        $withDate->assertCreated();

        $this->room->refresh();
        $this->assertTrue($this->room->status->isBlocked());
    }

    #[Test]
    public function start_resolve_close_rejouables_apres_succes_ne_sont_pas_un_echec(): void
    {
        $open = $this->actingAs($this->user)->postJson('/api/v1/establishment/maintenance-tickets', [
            'room_id' => $this->room->id,
            'title' => 'Télécommande HS',
            'description' => 'Piles à changer.',
            'priority' => 'LOW',
            'is_critical' => false,
        ]);
        $ticketId = $open->json('data.id');

        $this->actingAs($this->user)->postJson("/api/v1/establishment/maintenance-tickets/{$ticketId}/start")
            ->assertOk()->assertJsonPath('data.status', 'IN_PROGRESS');
        // Rejeu.
        $this->actingAs($this->user)->postJson("/api/v1/establishment/maintenance-tickets/{$ticketId}/start")
            ->assertOk()->assertJsonPath('data.status', 'IN_PROGRESS');

        $this->actingAs($this->user)->postJson("/api/v1/establishment/maintenance-tickets/{$ticketId}/resolve", [
            'resolution_note' => 'Piles remplacées.',
        ])->assertOk()->assertJsonPath('data.status', 'RESOLVED');

        $firstClose = $this->actingAs($this->user)->postJson("/api/v1/establishment/maintenance-tickets/{$ticketId}/close");
        $firstClose->assertOk()->assertJsonPath('data.status', 'CLOSED');
        // `close` sans note ne doit pas effacer celle écrite par `resolve`.
        $this->assertSame('Piles remplacées.', $firstClose->json('data.resolution_note'));

        // Rejeu — ne doit pas lever, ne doit pas écraser le fait déjà écrit.
        $again = $this->actingAs($this->user)->postJson("/api/v1/establishment/maintenance-tickets/{$ticketId}/close", [
            'resolution_note' => 'Autre texte.',
        ]);
        $again->assertOk()->assertJsonPath('data.status', 'CLOSED');
        $this->assertSame('Piles remplacées.', $again->json('data.resolution_note'));
    }

    #[Test]
    public function un_utilisateur_authentifie_sans_role_precis_peut_declarer_une_panne(): void
    {
        // M16-1 — déclarable par n'importe quel utilisateur
        // d'exploitation, aucun rôle particulier requis.
        $response = $this->actingAs($this->user)->postJson('/api/v1/establishment/maintenance-tickets', [
            'room_id' => $this->room->id,
            'title' => 'Ampoule grillée',
            'description' => 'Lampe de chevet HS.',
        ]);

        $response->assertCreated();
    }
}
