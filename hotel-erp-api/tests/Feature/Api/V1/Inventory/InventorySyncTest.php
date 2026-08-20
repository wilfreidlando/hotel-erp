<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Inventory;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Inventory\Models\StockLevel;
use App\Domain\Inventory\Models\StockMovement;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Support\Lamport\LamportClock;
use Database\Factories\Domain\Inventory\Models\StockItemFactory;
use Database\Factories\Domain\Inventory\Models\StockWarehouseFactory;
use Database\Seeders\RoleAndPermissionCatalogSeeder;
use Illuminate\Contracts\Redis\Connection as RedisConnection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 5, Lot 6 — preuve de bout en bout de la remontée Inventaire
 * (M34-É3), et de la migration `LamportCounter` → `LamportClock` (D-065).
 *
 * `RecordStockMovementAction` était déjà bien conçue (idempotente sur
 * `stock_operation_id`, solde recalculé jamais écrit) mais
 * `POST establishment/inventory/movements` n'avait **jamais fonctionné
 * une seule fois** : `RecordStockMovementInput` est `readonly`, le
 * contrôleur affectait `actor_user_id` après construction (`Error`
 * fatale systématique) ; les deux rôles autorisés
 * (`RecordStockMovementRequest`, `StockItemPolicy::recordMovement`)
 * référençaient des slugs absents de tout catalogue `EstablishmentRole`
 * (rejet systématique, quel que soit le rôle réel de l'appelant) ;
 * `StockLevel::$fillable` n'incluait pas `id` (`MassAssignmentException`
 * à la toute première écriture sur un article/magasin). Aucun test
 * HTTP n'existait pour l'exercer.
 */
final class InventorySyncTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Establishment $est;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement("SET app.bypass_rls = 'true'");
        $this->seed(RoleAndPermissionCatalogSeeder::class);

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
            'role' => 'stores_manager',
            'active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $role = Role::query()
            ->where('slug', EstablishmentRole::STORES_MANAGER->value)
            ->where('scope', RoleScope::ESTABLISHMENT->value)
            ->firstOrFail();
        UserRole::create([
            'user_id' => $this->user->id,
            'role_id' => $role->id,
            'establishment_id' => $this->est->id,
            'granted_at' => now(),
        ]);

        // Même patron que MaintenanceSyncTest — `LamportClock` est
        // `final`, adossée à un redis/db factices déterministes.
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

    private function payload(array $overrides = []): array
    {
        $warehouse = StockWarehouseFactory::new()->kitchen()->create(['establishment_id' => $this->est->id]);
        $item = StockItemFactory::new()->food()->create([
            'establishment_id' => $this->est->id,
            'default_warehouse_id' => $warehouse->id,
        ]);

        return array_merge([
            'establishment_id' => $this->est->id,
            'stock_item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'type' => 'PURCHASE_RECEIPT',
            'quantity' => '10',
            'unit_cost' => '2.5000',
        ], $overrides);
    }

    #[Test]
    public function record_movement_fonctionne_de_bout_en_bout(): void
    {
        $response = $this->actingAs($this->user)->postJson(
            '/api/v1/establishment/inventory/movements',
            $this->payload(),
        );

        $response->assertCreated();
        $this->assertSame(1, StockMovement::query()->count());
        $this->assertSame(1, StockLevel::query()->count());
    }

    #[Test]
    public function record_movement_rejoue_avec_le_meme_stock_operation_id_necree_pas_un_second_mouvement(): void
    {
        $operationId = (string) Str::uuid();
        $payload = $this->payload(['stock_operation_id' => $operationId]);

        $first = $this->actingAs($this->user)->postJson('/api/v1/establishment/inventory/movements', $payload);
        $first->assertCreated();

        // Rejeu — coupure simulée après un ACK jamais reçu par le terminal.
        $second = $this->actingAs($this->user)->postJson('/api/v1/establishment/inventory/movements', $payload);
        $second->assertCreated();
        $this->assertSame($first->json('data.id'), $second->json('data.id'));

        $this->assertSame(1, StockMovement::query()->where('stock_operation_id', $operationId)->count());
    }

    #[Test]
    public function record_movement_avec_un_id_client_rejoue_retrouve_le_meme_mouvement(): void
    {
        $movementId = (string) Str::uuid();
        $payload = $this->payload(['id' => $movementId, 'stock_operation_id' => (string) Str::uuid()]);

        $response = $this->actingAs($this->user)->postJson('/api/v1/establishment/inventory/movements', $payload);
        $response->assertCreated();
        $this->assertSame($movementId, $response->json('data.id'));
    }

    #[Test]
    public function le_solde_se_recalcule_a_partir_des_mouvements_jamais_ecrit_directement(): void
    {
        // M34-6/M34-7 — deux entrées successives, le solde est la
        // somme des faits, jamais une décrémentation directe.
        $warehouse = StockWarehouseFactory::new()->kitchen()->create(['establishment_id' => $this->est->id]);
        $item = StockItemFactory::new()->food()->create([
            'establishment_id' => $this->est->id,
            'default_warehouse_id' => $warehouse->id,
        ]);

        $this->actingAs($this->user)->postJson('/api/v1/establishment/inventory/movements', [
            'establishment_id' => $this->est->id,
            'stock_item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'type' => 'PURCHASE_RECEIPT',
            'quantity' => '10',
            'unit_cost' => '2.0000',
        ])->assertCreated();

        $this->actingAs($this->user)->postJson('/api/v1/establishment/inventory/movements', [
            'establishment_id' => $this->est->id,
            'stock_item_id' => $item->id,
            'warehouse_id' => $warehouse->id,
            'type' => 'SALE_CONSUMPTION',
            'quantity' => '-3',
        ])->assertCreated();

        $level = StockLevel::query()
            ->where('stock_item_id', $item->id)
            ->where('warehouse_id', $warehouse->id)
            ->firstOrFail();
        $this->assertSame('7.000', (string) $level->quantity_on_hand);
        $this->assertSame(2, StockMovement::query()->count(), 'Deux faits, jamais un solde réécrit.');
    }

    #[Test]
    public function un_utilisateur_sans_role_adapte_est_refuse(): void
    {
        $outsider = User::factory()->create();
        DB::table('user_establishment')->insert([
            'user_id' => $outsider->id,
            'establishment_id' => $this->est->id,
            'role' => 'housekeeper',
            'active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $hkRole = Role::query()
            ->where('slug', EstablishmentRole::HOUSEKEEPER->value)
            ->where('scope', RoleScope::ESTABLISHMENT->value)
            ->firstOrFail();
        UserRole::create([
            'user_id' => $outsider->id,
            'role_id' => $hkRole->id,
            'establishment_id' => $this->est->id,
            'granted_at' => now(),
        ]);

        $response = $this->actingAs($outsider)->postJson(
            '/api/v1/establishment/inventory/movements',
            $this->payload(),
        );

        $response->assertForbidden();
    }
}
