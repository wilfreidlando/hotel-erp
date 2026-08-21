<?php

declare(strict_types=1);

namespace Tests\Feature\Establishment;

use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Écart GR-É audit portail groupe (21 août 2026) — « création de marque
 * garantie en échec ». `CreateBrandRequest` exigeait `group_id` dans le
 * corps de la requête alors que la route `/group/brands` vit sous le
 * middleware `group.context` (`EnsureGroupContext`), qui ne l'y place
 * jamais : le front (`BrandSheet`) n'envoyait donc jamais ce champ et
 * toute création échouait en 422.
 *
 * Corrigé en reproduisant le pattern déjà en place pour les
 * établissements (`CreateEstablishmentInput::fromRequest`) : le
 * `group_id` est résolu depuis le contexte de la requête (en-tête
 * `X-Group-Id`, seule stratégie exercée ici), jamais depuis le corps —
 * qui ne sert de repli que si le contexte n'a rien résolu.
 *
 * Fichier séparé de `EstablishmentApiTest` (qui contient déjà trois
 * tests Brand, mais dont le fixture `$this->admin` ne pose aucun
 * contexte groupe — pré-existant, 17/21 tests de ce fichier échouent
 * pour la même raison, indépendamment de ce correctif ; voir §11 de la
 * fiche niveau-groupe, GR-É17).
 */
final class CreateBrandContextTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->platformAdmin()->create();
        $this->group = Group::factory()->create();
    }

    #[Test]
    public function create_brand_resolves_group_from_context_without_body_group_id(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->withHeaders(['X-Group-Id' => $this->group->id])
            ->postJson('/api/v1/group/brands', [
                'name' => 'Sunrise Resort',
                'code' => 'SR',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Sunrise Resort')
            ->assertJsonPath('data.group_id', $this->group->id);

        $this->assertDatabaseHas('brands', [
            'group_id' => $this->group->id,
            'code' => 'SR',
        ]);
    }

    #[Test]
    public function create_brand_context_wins_over_a_body_group_id(): void
    {
        $otherGroup = Group::factory()->create();

        $response = $this->actingAs($this->admin, 'sanctum')
            ->withHeaders(['X-Group-Id' => $this->group->id])
            ->postJson('/api/v1/group/brands', [
                'group_id' => $otherGroup->id,
                'name' => 'Littoral Hotels',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.group_id', $this->group->id);

        $this->assertDatabaseHas('brands', [
            'name' => 'Littoral Hotels',
            'group_id' => $this->group->id,
        ]);
        $this->assertDatabaseMissing('brands', [
            'name' => 'Littoral Hotels',
            'group_id' => $otherGroup->id,
        ]);
    }

    #[Test]
    public function create_brand_without_any_group_context_is_rejected(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/group/brands', [
                'name' => 'Orphan Brand',
            ]);

        // Bloqué par `EnsureGroupContext` avant même d'atteindre
        // `CreateBrandInput::fromRequest()` — l'utilisateur n'a ni
        // en-tête `X-Group-Id`, ni rattachement groupe.
        $response->assertForbidden();
    }
}
