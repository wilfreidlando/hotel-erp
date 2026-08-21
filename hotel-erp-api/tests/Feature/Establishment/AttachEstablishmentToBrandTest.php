<?php

declare(strict_types=1);

namespace Tests\Feature\Establishment;

use App\Domain\Establishment\Models\Brand;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Écart GR-É audit portail groupe (21 août 2026) — « aucun écran ne
 * permet de rattacher un établissement à une marque ». L'écran
 * (`brand-detail-page.tsx`, geste « Rattacher un établissement »)
 * réutilise `PATCH /group/establishments/{id}` (déjà existant,
 * `EstablishmentController::update` → `UpdateEstablishmentAction`) :
 * aucun nouvel endpoint n'a été créé, conformément à la consigne reçue
 * (pas de route inventée sans ADR).
 *
 * Ces tests prouvent le mécanisme dont dépend l'écran :
 *   - rattacher un établissement libre à une marque ;
 *   - changer un établissement de marque (GR-10 : zéro ou une
 *     marque — un rattachement en remplace un autre, jamais de
 *     cumul).
 *
 * Le geste inverse (retirer complètement un établissement de toute
 * marque, `brand_id: null`) n'est pas exercé ici : l'action backend
 * (`UpdateEstablishmentAction::execute`) filtre les valeurs `null` de
 * son tableau de mise à jour (`array_filter(..., fn ($v) => $v !==
 * null)`), donc un `brand_id: null` explicite est silencieusement
 * ignoré. Écart distinct, non corrigé ici (hors périmètre reçu) — voir
 * GR-É16 dans la fiche niveau-groupe.
 */
final class AttachEstablishmentToBrandTest extends TestCase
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
    public function attaching_an_unbranded_establishment_sets_its_brand_id(): void
    {
        $brand = Brand::factory()->create(['group_id' => $this->group->id]);
        $establishment = Establishment::factory()->create([
            'group_id' => $this->group->id,
            'brand_id' => null,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->withHeaders(['X-Group-Id' => $this->group->id])
            ->patchJson("/api/v1/group/establishments/{$establishment->id}", [
                'brand_id' => $brand->id,
            ]);

        $response->assertOk()->assertJsonPath('data.brand_id', $brand->id);
        $this->assertDatabaseHas('establishments', [
            'id' => $establishment->id,
            'brand_id' => $brand->id,
        ]);
    }

    #[Test]
    public function attaching_to_a_new_brand_replaces_the_previous_one(): void
    {
        $formerBrand = Brand::factory()->create(['group_id' => $this->group->id]);
        $newBrand = Brand::factory()->create(['group_id' => $this->group->id]);
        $establishment = Establishment::factory()->create([
            'group_id' => $this->group->id,
            'brand_id' => $formerBrand->id,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->withHeaders(['X-Group-Id' => $this->group->id])
            ->patchJson("/api/v1/group/establishments/{$establishment->id}", [
                'brand_id' => $newBrand->id,
            ]);

        $response->assertOk()->assertJsonPath('data.brand_id', $newBrand->id);
        $this->assertDatabaseHas('establishments', [
            'id' => $establishment->id,
            'brand_id' => $newBrand->id,
        ]);
    }
}
