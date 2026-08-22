<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Guest;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Guest\Actions\ProposeGuestCorrespondenceAction;
use App\Domain\Guest\Actions\RejectGuestCorrespondenceAction;
use App\Domain\Guest\Actions\SplitGuestCorrespondenceAction;
use App\Domain\Guest\Actions\ValidateGuestCorrespondenceAction;
use App\Domain\Guest\Exceptions\InvalidCorrespondenceStatusException;
use App\Domain\Guest\Models\Guest;
use App\Domain\Guest\Models\GuestCorrespondence;
use App\Domain\Guest\Models\GuestCorrespondenceCluster;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 7 — Module 24, annuaire de correspondance (D-009, D-035).
 * « Le système propose, l'humain valide » — aucun de ces tests ne
 * doit trouver un cluster CONFIRMED sans passage explicite par
 * {@see ValidateGuestCorrespondenceAction}.
 */
final class GuestCorrespondenceTest extends TestCase
{
    use RefreshDatabase;

    private string $actorId;

    private Group $group;
    private Establishment $establishmentA;
    private Establishment $establishmentB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actorId = User::factory()->create()->id;
        $this->group = Group::factory()->create();
        $this->establishmentA = Establishment::factory()->create(['group_id' => $this->group->id]);
        $this->establishmentB = Establishment::factory()->create(['group_id' => $this->group->id]);
    }

    #[Test]
    public function proposes_a_cluster_on_matching_email_across_establishments(): void
    {
        Guest::factory()->forEstablishment($this->establishmentA)->create(['email' => 'jean@example.com']);
        $newGuest = Guest::factory()->forEstablishment($this->establishmentB)->create(['email' => 'JEAN@example.com']);

        $cluster = app(ProposeGuestCorrespondenceAction::class)->execute($newGuest);

        $this->assertNotNull($cluster);
        $this->assertSame(GuestCorrespondenceCluster::STATUS_PROPOSED, $cluster->status);
        $this->assertSame(GuestCorrespondenceCluster::MATCHED_ON_EMAIL, $cluster->matched_on);
        $this->assertCount(2, $cluster->members);
    }

    #[Test]
    public function proposes_a_cluster_on_matching_phone(): void
    {
        Guest::factory()->forEstablishment($this->establishmentA)->create([
            'email' => null,
            'phone' => '690 12 34 56',
        ]);
        $newGuest = Guest::factory()->forEstablishment($this->establishmentB)->create([
            'email' => null,
            'phone' => '690123456',
        ]);

        $cluster = app(ProposeGuestCorrespondenceAction::class)->execute($newGuest);

        $this->assertNotNull($cluster);
        $this->assertSame(GuestCorrespondenceCluster::MATCHED_ON_PHONE, $cluster->matched_on);
    }

    #[Test]
    public function does_not_propose_a_cluster_without_any_matching_criterion(): void
    {
        Guest::factory()->forEstablishment($this->establishmentA)->create([
            'email' => 'a@example.com',
            'phone' => '111111',
        ]);
        $newGuest = Guest::factory()->forEstablishment($this->establishmentB)->create([
            'email' => 'b@example.com',
            'phone' => '222222',
        ]);

        $cluster = app(ProposeGuestCorrespondenceAction::class)->execute($newGuest);

        $this->assertNull($cluster);
    }

    #[Test]
    public function never_matches_across_two_different_groups(): void
    {
        $otherGroup = Group::factory()->create();
        $otherEstablishment = Establishment::factory()->create(['group_id' => $otherGroup->id]);

        Guest::factory()->forEstablishment($otherEstablishment)->create(['email' => 'same@example.com']);
        $newGuest = Guest::factory()->forEstablishment($this->establishmentA)->create(['email' => 'same@example.com']);

        $cluster = app(ProposeGuestCorrespondenceAction::class)->execute($newGuest);

        $this->assertNull($cluster, 'M24-4 — aucun appariement ne franchit la frontière d\'un groupe.');
    }

    #[Test]
    public function validating_a_proposed_cluster_traces_the_author_and_date(): void
    {
        $guestA = Guest::factory()->forEstablishment($this->establishmentA)->create(['email' => 'x@example.com']);
        $guestB = Guest::factory()->forEstablishment($this->establishmentB)->create(['email' => 'x@example.com']);
        $cluster = app(ProposeGuestCorrespondenceAction::class)->execute($guestB);

        $confirmed = app(ValidateGuestCorrespondenceAction::class)->execute($cluster, $this->actorId);

        $this->assertSame(GuestCorrespondenceCluster::STATUS_CONFIRMED, $confirmed->status);
        $this->assertSame($this->actorId, $confirmed->validated_by_user_id);
        $this->assertNotNull($confirmed->validated_at);
    }

    #[Test]
    public function a_confirmed_cluster_cannot_be_validated_again(): void
    {
        $guestA = Guest::factory()->forEstablishment($this->establishmentA)->create(['email' => 'y@example.com']);
        $guestB = Guest::factory()->forEstablishment($this->establishmentB)->create(['email' => 'y@example.com']);
        $cluster = app(ProposeGuestCorrespondenceAction::class)->execute($guestB);
        app(ValidateGuestCorrespondenceAction::class)->execute($cluster, $this->actorId);

        $this->expectException(InvalidCorrespondenceStatusException::class);
        app(ValidateGuestCorrespondenceAction::class)->execute($cluster->fresh(), $this->actorId);
    }

    #[Test]
    public function rejecting_a_proposed_cluster_marks_it_rejected_not_deleted(): void
    {
        $guestA = Guest::factory()->forEstablishment($this->establishmentA)->create(['email' => 'z@example.com']);
        $guestB = Guest::factory()->forEstablishment($this->establishmentB)->create(['email' => 'z@example.com']);
        $cluster = app(ProposeGuestCorrespondenceAction::class)->execute($guestB);

        $rejected = app(RejectGuestCorrespondenceAction::class)->execute($cluster, $this->actorId);

        $this->assertSame(GuestCorrespondenceCluster::STATUS_REJECTED, $rejected->status);
        $this->assertDatabaseHas('guest_correspondence_clusters', ['id' => $cluster->id]);
        $this->assertCount(2, GuestCorrespondence::query()->where('cluster_id', $cluster->id)->get());
    }

    #[Test]
    public function splitting_a_member_removes_only_that_member(): void
    {
        $guestA = Guest::factory()->forEstablishment($this->establishmentA)->create(['email' => 'w@example.com']);
        $guestB = Guest::factory()->forEstablishment($this->establishmentB)->create(['email' => 'w@example.com']);
        $cluster = app(ProposeGuestCorrespondenceAction::class)->execute($guestB);
        app(ValidateGuestCorrespondenceAction::class)->execute($cluster, $this->actorId);

        $memberToSplit = GuestCorrespondence::query()
            ->where('cluster_id', $cluster->id)
            ->where('guest_id', $guestB->id)
            ->firstOrFail();

        app(SplitGuestCorrespondenceAction::class)->execute($memberToSplit, $this->actorId, 'Fausse correspondance');

        $this->assertDatabaseMissing('guest_correspondences', ['id' => $memberToSplit->id]);
        // Un seul membre restant — le cluster ne désigne plus de
        // correspondance réelle, marqué REJECTED (pas supprimé, P8).
        $this->assertSame(GuestCorrespondenceCluster::STATUS_REJECTED, $cluster->fresh()->status);
    }

    #[Test]
    public function a_guest_already_in_a_cluster_is_not_proposed_a_second_time(): void
    {
        $guestA = Guest::factory()->forEstablishment($this->establishmentA)->create(['email' => 'v@example.com']);
        $guestB = Guest::factory()->forEstablishment($this->establishmentB)->create(['email' => 'v@example.com']);
        app(ProposeGuestCorrespondenceAction::class)->execute($guestB);

        $establishmentC = Establishment::factory()->create(['group_id' => $this->group->id]);
        $guestC = Guest::factory()->forEstablishment($establishmentC)->create(['email' => 'v@example.com']);

        $secondCluster = app(ProposeGuestCorrespondenceAction::class)->execute($guestC);

        // Limite assumée et signalée (voir docblock de l'Action) :
        // pas de fusion automatique avec un cluster existant.
        $this->assertNull($secondCluster);
    }
}
