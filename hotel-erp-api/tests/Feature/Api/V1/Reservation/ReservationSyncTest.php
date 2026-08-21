<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Reservation;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Guest\Models\Guest;
use App\Domain\Identity\Models\User;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Room\Models\Room;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Support\Lamport\LamportClock;
use Illuminate\Contracts\Redis\Connection as RedisConnection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 5, Lot 7 — preuve de bout en bout de la remontée
 * Réservations (M9-É8) et de sa revalidation de disponibilité
 * (M9-6/M9-7), jusque-là totalement absente en ligne comme
 * hors-ligne : une réservation prise sur une catégorie déjà
 * entièrement vendue était acceptée sans le moindre contrôle.
 *
 * `UpsertReservationAction` délègue désormais à
 * {@see \App\Domain\Reservation\Actions\CreateReservationAction} pour
 * toute création (id inconnu), qui vérifie elle-même la disponibilité
 * avant d'écrire — le même contrôle protège donc le guichet en ligne
 * (`ReservationController::store()`) et la remontée hors-ligne.
 */
final class ReservationSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Establishment $establishment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance('tenancy.disabled', true);

        // `LamportClock` est `final` : Mockery ne peut plus la
        // remplacer par substitution de type (même correctif que
        // `MaintenanceSyncTest`/`InventorySyncTest`/`CreateReservationActionTest`).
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

        $this->establishment = Establishment::factory()->create();
        $this->user = User::factory()->create();
        $this->user->establishments()->attach($this->establishment->id, [
            'role' => 'admin',
            'active' => true,
            'joined_at' => now(),
        ]);

        // `EnsureEstablishmentActive` exige un abonnement actif sur
        // le groupe de l'établissement — même patron que
        // `MaintenanceSyncTest`/`ReservationApiTest`.
        $plan = Plan::create([
            'code' => 'test-plan-' . substr((string) $this->establishment->id, 0, 8),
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
            'group_id' => $this->establishment->group_id,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_starts_at' => now(),
            'current_period_ends_at' => now()->addMonth(),
        ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Même patron que `ReservationBlacklistTest::makeGuest()`.
     */
    private function makeBlacklistedGuest(): Guest
    {
        $guest = new Guest();
        $guest->id = (string) Str::uuid();
        $guest->establishment_id = $this->establishment->id;
        $guest->first_name = 'Client';
        $guest->last_name = 'Signalé';
        $guest->blacklist_status = Guest::BLACKLIST_ACTIVE;
        $guest->save();

        return $guest;
    }

    #[Test]
    public function une_remontee_rejouee_avec_le_meme_id_ne_cree_pas_une_seconde_reservation(): void
    {
        // Le client réel pair toujours `id` et `idempotency_key` sur
        // une création hors-ligne (ADR-0050 §2.7) : c'est la clé qui
        // porte l'idempotence, l'id seul ne suffit pas à distinguer
        // un rejeu d'une modification ultérieure légitime au même id.
        $reservationId = (string) Str::uuid();
        $idem = (string) Str::uuid();
        $payload = [
            'reservations' => [[
                'id' => $reservationId,
                'reference' => 'RES-OFFLINE-ID',
                'guest_full_name' => 'Guest Coupure',
                'check_in_date' => '2026-09-01',
                'check_out_date' => '2026-09-03',
                'adults' => 1,
                'created_offline' => true,
                'lamport_seq' => 1,
                'idempotency_key' => $idem,
            ]],
            'terminal_id' => 'TABLET-01',
        ];

        $first = $this->actingAs($this->user)->postJson('/api/v1/establishment/sync/reservations', $payload);
        $first->assertOk()->assertJsonPath('data.synced', 1);

        // Rejeu — ACK jamais reçu par le terminal avant la coupure suivante.
        $second = $this->actingAs($this->user)->postJson('/api/v1/establishment/sync/reservations', $payload);
        $second->assertOk()->assertJsonPath('data.synced', 1);

        $this->assertSame(1, Reservation::query()->where('id', $reservationId)->count());
    }

    #[Test]
    public function une_remontee_rejouee_avec_la_meme_cle_didempotence_ne_cree_pas_une_seconde_reservation(): void
    {
        $idem = (string) Str::uuid();
        $payload = [
            'reservations' => [[
                'reference' => 'RES-OFFLINE-IDEM',
                'guest_full_name' => 'Guest Coupure',
                'check_in_date' => '2026-09-01',
                'check_out_date' => '2026-09-03',
                'adults' => 1,
                'created_offline' => true,
                'lamport_seq' => 1,
                'idempotency_key' => $idem,
            ]],
        ];

        $this->actingAs($this->user)->postJson('/api/v1/establishment/sync/reservations', $payload)->assertOk();
        $this->actingAs($this->user)->postJson('/api/v1/establishment/sync/reservations', $payload)->assertOk();

        $this->assertSame(1, Reservation::query()->where('idempotency_key', $idem)->count());
    }

    #[Test]
    public function une_creation_hors_ligne_sur_une_categorie_epuisee_est_rejetee_sans_etre_absorbee(): void
    {
        $category = RoomCategory::factory()->create(['establishment_id' => $this->establishment->id]);
        $room = Room::factory()->create([
            'establishment_id' => $this->establishment->id,
            'room_category_id' => $category->id,
        ]);
        // La seule chambre de la catégorie est déjà tenue par une
        // réservation qui chevauche exactement le séjour demandé.
        Reservation::factory()->create([
            'establishment_id' => $this->establishment->id,
            'room_category_id' => $category->id,
            'status' => ReservationStatus::CONFIRMED,
            'check_in_date' => '2026-09-01',
            'check_out_date' => '2026-09-03',
        ]);

        $payload = [
            'reservations' => [[
                'reference' => 'RES-OFFLINE-FULL',
                'guest_full_name' => 'Guest Refusé',
                'check_in_date' => '2026-09-01',
                'check_out_date' => '2026-09-03',
                'adults' => 1,
                'room_category_id' => $category->id,
                'created_offline' => true,
                'lamport_seq' => 1,
            ]],
        ];

        $response = $this->actingAs($this->user)->postJson('/api/v1/establishment/sync/reservations', $payload);

        $response->assertOk()
            ->assertJsonPath('data.synced', 0)
            ->assertJsonCount(1, 'data.rejected')
            ->assertJsonPath('data.rejected.0.reason_code', 'BUSINESS_REJECTION');

        $this->assertSame(0, Reservation::query()->where('reference', 'RES-OFFLINE-FULL')->count());
        $this->assertSame(1, Room::query()->where('room_category_id', $category->id)->count(), 'Fixture sanity check.');
        unset($room);
    }

    #[Test]
    public function une_remontee_avec_un_lamport_plus_ancien_que_le_serveur_est_rejetee_sans_ecraser(): void
    {
        $existing = Reservation::factory()->create([
            'establishment_id' => $this->establishment->id,
            'reference' => 'RES-STALE',
            'status' => ReservationStatus::CONFIRMED,
            'lamport_seq' => 500,
        ]);

        $payload = [
            'reservations' => [[
                'id' => $existing->id,
                'reference' => 'RES-STALE',
                'guest_full_name' => 'Écriture périmée',
                'check_in_date' => $existing->check_in_date->toDateString(),
                'check_out_date' => $existing->check_out_date->toDateString(),
                'adults' => 1,
                'status' => 'CANCELLED',
                'lamport_seq' => 3,
            ]],
        ];

        $response = $this->actingAs($this->user)->postJson('/api/v1/establishment/sync/reservations', $payload);

        $response->assertOk()
            ->assertJsonPath('data.synced', 0)
            ->assertJsonCount(1, 'data.rejected')
            ->assertJsonPath('data.rejected.0.reason_code', 'LAMPORT_CONFLICT');

        $existing->refresh();
        $this->assertSame('CONFIRMED', $existing->status->value, 'Écriture périmée : ne doit jamais muter l\'état.');
    }

    #[Test]
    public function une_creation_hors_ligne_avec_une_chambre_libre_dans_la_categorie_est_acceptee(): void
    {
        $category = RoomCategory::factory()->create(['establishment_id' => $this->establishment->id]);
        Room::factory()->create([
            'establishment_id' => $this->establishment->id,
            'room_category_id' => $category->id,
        ]);

        $payload = [
            'reservations' => [[
                'reference' => 'RES-OFFLINE-OK',
                'guest_full_name' => 'Guest Accepté',
                'check_in_date' => '2026-09-10',
                'check_out_date' => '2026-09-12',
                'adults' => 1,
                'room_category_id' => $category->id,
                'created_offline' => true,
                'lamport_seq' => 1,
            ]],
        ];

        $response = $this->actingAs($this->user)->postJson('/api/v1/establishment/sync/reservations', $payload);

        $response->assertOk()
            ->assertJsonPath('data.synced', 1)
            ->assertJsonCount(0, 'data.rejected')
            ->assertJsonPath('data.entities.0.reference', 'RES-OFFLINE-OK');

        $this->assertDatabaseHas('reservations', [
            'reference' => 'RES-OFFLINE-OK',
            'room_category_id' => $category->id,
            'created_offline' => true,
        ]);
    }

    /**
     * M9-É17 — la remontée hors-ligne porte désormais le même champ
     * `blacklist_waiver_reason` que le guichet en ligne
     * (`CreateReservationRequest`). Sans lui, une création pour un
     * client signalé est refusée par `EnsureGuestNotBlacklistedAction`
     * (même Action qu'en ligne, appelée par `CreateReservationAction`)
     * — rejet typé dans `data.rejected[]`, jamais une exception HTTP
     * brute : le contrat de remontée (Chantier 5, Lot 7) veut que
     * chaque ligne apparaisse exactement une fois, dans `entities` ou
     * dans `rejected`.
     */
    #[Test]
    public function une_creation_hors_ligne_pour_un_client_en_liste_noire_sans_raison_est_rejetee(): void
    {
        $guest = $this->makeBlacklistedGuest();

        $payload = [
            'reservations' => [[
                'reference' => 'RES-OFFLINE-BL-REFUSED',
                'guest_id' => $guest->id,
                'guest_full_name' => 'Client Signalé',
                'check_in_date' => '2026-09-01',
                'check_out_date' => '2026-09-03',
                'adults' => 1,
                'created_offline' => true,
                'lamport_seq' => 1,
            ]],
        ];

        $response = $this->actingAs($this->user)->postJson('/api/v1/establishment/sync/reservations', $payload);

        $response->assertOk()
            ->assertJsonPath('data.synced', 0)
            ->assertJsonCount(1, 'data.rejected')
            ->assertJsonPath('data.rejected.0.reason_code', 'BLACKLISTED_GUEST');

        $this->assertSame(
            0,
            Reservation::query()->where('reference', 'RES-OFFLINE-BL-REFUSED')->count(),
            'Aucune réservation ne doit exister pour un client signalé sans dérogation tracée.',
        );
    }

    /**
     * M9-É17 (suite) — avec `blacklist_waiver_reason` fourni dans la
     * remontée, la réservation est créée et la dérogation tracée
     * (`blacklist_waived_by_user_id`/`_reason`/`_at`), exactement
     * comme `ReservationBlacklistTest::head_receptionist_can_waive_the_blacklist_and_the_waiver_is_traced()`
     * le prouve côté guichet en ligne. `blacklist_waived_by_user_id`
     * doit porter l'utilisateur authentifié de la session de
     * synchronisation, pas une valeur vide (colonne UUID).
     */
    #[Test]
    public function une_creation_hors_ligne_pour_un_client_en_liste_noire_avec_raison_est_acceptee_et_tracee(): void
    {
        $guest = $this->makeBlacklistedGuest();

        $payload = [
            'reservations' => [[
                'reference' => 'RES-OFFLINE-BL-WAIVED',
                'guest_id' => $guest->id,
                'guest_full_name' => 'Client Signalé',
                'check_in_date' => '2026-09-01',
                'check_out_date' => '2026-09-03',
                'adults' => 1,
                'created_offline' => true,
                'lamport_seq' => 1,
                'blacklist_waiver_reason' => 'Dérogation accordée au comptoir pendant la coupure.',
            ]],
        ];

        $response = $this->actingAs($this->user)->postJson('/api/v1/establishment/sync/reservations', $payload);

        $response->assertOk()
            ->assertJsonPath('data.synced', 1)
            ->assertJsonCount(0, 'data.rejected');

        $reservation = Reservation::query()->where('reference', 'RES-OFFLINE-BL-WAIVED')->firstOrFail();
        $this->assertSame($this->user->id, $reservation->blacklist_waived_by_user_id);
        $this->assertSame(
            'Dérogation accordée au comptoir pendant la coupure.',
            $reservation->blacklist_waiver_reason,
        );
        $this->assertNotNull($reservation->blacklist_waived_at);
    }
}
