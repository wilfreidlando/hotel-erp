<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Guest;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Guest\Actions\RecordGuestPreferenceAction;
use App\Domain\Guest\Models\Guest;
use App\Domain\Guest\Models\GuestPreference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 24 — M24-É11 : premier test de cette Action. Avant ce
 * chantier, `guest_preferences.key` n'existait pas et toute requête
 * `->where('key', ...)` échouait en SQL — l'Action n'avait jamais pu
 * être exercée réellement.
 */
final class RecordGuestPreferenceActionTest extends TestCase
{
    use RefreshDatabase;

    private Establishment $establishment;
    private Guest $guest;

    protected function setUp(): void
    {
        parent::setUp();
        $this->establishment = Establishment::factory()->create();
        $this->guest = Guest::factory()->forEstablishment($this->establishment)->create();
    }

    #[Test]
    public function creates_a_new_preference_with_confidence_from_origin(): void
    {
        $pref = app(RecordGuestPreferenceAction::class)->execute(
            guestId: $this->guest->id,
            establishmentId: $this->establishment->id,
            category: GuestPreference::CATEGORY_PILLOW,
            key: 'pillow-type',
            value: 'firm',
            origin: GuestPreference::ORIGIN_OBSERVED,
        );

        $this->assertSame('firm', $pref->value);
        $this->assertSame(0.8, (float) $pref->confidence_score);
        $this->assertSame($this->establishment->id, $pref->establishment_id);
    }

    #[Test]
    public function re_recording_the_same_key_updates_instead_of_duplicating(): void
    {
        $action = app(RecordGuestPreferenceAction::class);

        $first = $action->execute(
            guestId: $this->guest->id,
            establishmentId: $this->establishment->id,
            category: GuestPreference::CATEGORY_DIETARY,
            key: 'diet',
            value: 'vegetarian',
            origin: GuestPreference::ORIGIN_INFERRED,
        );

        $second = $action->execute(
            guestId: $this->guest->id,
            establishmentId: $this->establishment->id,
            category: GuestPreference::CATEGORY_DIETARY,
            key: 'diet',
            value: 'vegan',
            origin: GuestPreference::ORIGIN_DECLARED,
        );

        $this->assertSame($first->id, $second->id);
        $this->assertSame('vegan', $second->value);
        $this->assertSame(1.0, (float) $second->confidence_score);
        $this->assertSame(1, GuestPreference::query()->where('guest_id', $this->guest->id)->count());
    }

    #[Test]
    public function confidence_score_never_decreases_on_update(): void
    {
        $action = app(RecordGuestPreferenceAction::class);

        $action->execute(
            guestId: $this->guest->id,
            establishmentId: $this->establishment->id,
            category: GuestPreference::CATEGORY_FLOOR,
            key: 'floor',
            value: 'high',
            origin: GuestPreference::ORIGIN_DECLARED,
        );

        $updated = $action->execute(
            guestId: $this->guest->id,
            establishmentId: $this->establishment->id,
            category: GuestPreference::CATEGORY_FLOOR,
            key: 'floor',
            value: 'high',
            origin: GuestPreference::ORIGIN_INFERRED,
        );

        $this->assertSame(1.0, (float) $updated->confidence_score);
    }
}
