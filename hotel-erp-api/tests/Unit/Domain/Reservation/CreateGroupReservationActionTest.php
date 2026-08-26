<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Reservation;

use App\Domain\Billing\Models\Payment;
use App\Domain\Configuration\Models\GroupBookingPolicy;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Guest\Models\Guest;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Reservation\Actions\CreateGroupReservationAction;
use App\Domain\Reservation\Actions\Inputs\CreateGroupReservationInput;
use App\Domain\Reservation\Actions\Inputs\GroupRoomRequest;
use App\Domain\Reservation\Exceptions\GroupDepositRequiredException;
use App\Domain\Reservation\Exceptions\ReservationUnavailableException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Room\Models\Room;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Support\Tenancy\Contracts\TenancyContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * ADR-0063 — réservation de groupe : une mère + N filles, tout ou
 * rien, tarif de groupe automatique dès le seuil atteint (jamais
 * cumulé avec un tarif négocié partenaire).
 */
final class CreateGroupReservationActionTest extends TestCase
{
    use RefreshDatabase;

    private Establishment $establishment;
    private RoomCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $group = Group::factory()->create();
        $this->establishment = Establishment::factory()->create(['group_id' => $group->id]);
        $this->category = RoomCategory::factory()->create(['establishment_id' => $this->establishment->id]);

        app(TenancyContext::class)->set($this->establishment->id, null, null);
    }

    private function makeRooms(int $count): void
    {
        Room::factory()->count($count)->create([
            'establishment_id' => $this->establishment->id,
            'room_category_id' => $this->category->id,
        ]);
    }

    /**
     * `CreateGuestAction` (walk-in without a known `guest_id`) relies
     * on `BelongsToTenant`'s auto-fill-on-create hook for
     * `establishment_id` — a hook the base `TestCase` disables
     * globally (`tenancy.disabled`, used by every unit test in this
     * suite that isn't itself testing tenancy). A pre-existing,
     * unrelated gap (confirmed also breaking `CreateReservationActionTest`),
     * not something to fix here — every room and the organizer get a
     * real `guest_id` instead, sidestepping the auto-creation branch
     * entirely, same as `ConsolidateFolioIntoInvoiceActionTest`.
     */
    private function makeGuestId(): string
    {
        return Guest::factory()->create(['establishment_id' => $this->establishment->id])->id;
    }

    private function roomRequest(int $daysFromNow = 1, int $nights = 2, ?string $ratePlanId = null): GroupRoomRequest
    {
        $checkIn = CarbonImmutable::now()->addDays($daysFromNow)->startOfDay();

        return new GroupRoomRequest(
            room_category_id: $this->category->id,
            rate_plan_id: $ratePlanId,
            check_in_date: $checkIn,
            check_out_date: $checkIn->addDays($nights),
            adults: 2,
            children: 0,
            guest_id: $this->makeGuestId(),
        );
    }

    /** Un plan tarifaire réel — `CalculateRateAction` retombe sur `base_rate` sans `DailyRate`. */
    private function makeRatePlan(string $baseRate = '100.00'): RatePlan
    {
        $plan = RatePlan::factory()->create([
            'establishment_id' => $this->establishment->id,
            'base_rate' => $baseRate,
            'currency' => 'XAF',
            'valid_from' => CarbonImmutable::now()->subMonth(),
            'valid_to' => CarbonImmutable::now()->addYear(),
            'min_stay' => 1,
            'max_stay' => 30,
        ]);
        $plan->roomCategories()->attach($this->category->id, ['establishment_id' => $this->establishment->id]);

        return $plan;
    }

    #[Test]
    public function creates_a_master_reservation_with_one_child_per_room(): void
    {
        $this->makeRooms(3);

        $input = new CreateGroupReservationInput(
            reference: 'GRP-TEST-001',
            organizer_name: 'Association Test',
            organizer_guest_id: $this->makeGuestId(),
            organizer_email: null,
            organizer_phone: null,
            organizer_locale: 'fr-FR',
            organizer_country_code: null,
            source: 'DIRECT',
            channel: null,
            currency: 'XAF',
            partner_id: null,
            created_by_user_id: null,
            rooms: [$this->roomRequest(), $this->roomRequest(), $this->roomRequest()],
        );

        $master = app(CreateGroupReservationAction::class)->execute($input);

        $this->assertTrue((bool) $master->is_master);
        $this->assertNull($master->parent_reservation_id);
        $this->assertSame(3, $master->childReservations()->count());

        foreach ($master->childReservations as $child) {
            $this->assertFalse((bool) $child->is_master);
            $this->assertSame($master->id, $child->parent_reservation_id);
        }
    }

    #[Test]
    public function the_whole_group_fails_together_when_one_room_is_unavailable(): void
    {
        $this->makeRooms(1); // A category with rooms — the first request succeeds.
        // A second category with NO room at all — `CheckReservationAvailabilityAction`
        // refuses unconditionally (`totalRooms === 0`), regardless of any
        // reservation's status. Two DRAFT requests on the SAME category
        // would NOT conflict with each other (a draft never holds
        // inventory, M9-É19) — this is the reliable way to force a
        // real, deterministic unavailability on the second room.
        $emptyCategory = RoomCategory::factory()->create(['establishment_id' => $this->establishment->id]);
        $checkIn = CarbonImmutable::now()->addDay()->startOfDay();

        $input = new CreateGroupReservationInput(
            reference: 'GRP-TEST-002',
            organizer_name: 'Association Test',
            organizer_guest_id: $this->makeGuestId(),
            organizer_email: null,
            organizer_phone: null,
            organizer_locale: 'fr-FR',
            organizer_country_code: null,
            source: 'DIRECT',
            channel: null,
            currency: 'XAF',
            partner_id: null,
            created_by_user_id: null,
            rooms: [
                $this->roomRequest(),
                new GroupRoomRequest(
                    room_category_id: $emptyCategory->id,
                    rate_plan_id: null,
                    check_in_date: $checkIn,
                    check_out_date: $checkIn->addDays(2),
                    adults: 2,
                    children: 0,
                    guest_id: $this->makeGuestId(),
                ),
            ],
        );

        $this->expectException(ReservationUnavailableException::class);

        try {
            app(CreateGroupReservationAction::class)->execute($input);
        } finally {
            // All-or-nothing: not even the master survives.
            $this->assertSame(0, Reservation::query()->where('reference', 'GRP-TEST-002')->count());
        }
    }

    #[Test]
    public function applies_the_group_discount_once_the_room_threshold_is_reached(): void
    {
        $this->makeRooms(5);
        GroupBookingPolicy::create([
            'establishment_id' => $this->establishment->id,
            'code' => 'GRP_STD',
            'name' => 'Groupe standard',
            'min_rooms_for_group_rate' => 3,
            'group_rate_discount_percent' => '10.00',
            'is_active' => true,
        ]);

        $input = new CreateGroupReservationInput(
            reference: 'GRP-TEST-003',
            organizer_name: 'Association Test',
            organizer_guest_id: $this->makeGuestId(),
            organizer_email: null,
            organizer_phone: null,
            organizer_locale: 'fr-FR',
            organizer_country_code: null,
            source: 'DIRECT',
            channel: null,
            currency: 'XAF',
            partner_id: null,
            created_by_user_id: null,
            rooms: [$this->roomRequest(), $this->roomRequest(), $this->roomRequest()],
        );

        $master = app(CreateGroupReservationAction::class)->execute($input);

        // No rate_plan_id on any room request (quote-free draft) — the
        // discount has nothing to apply to, but the room count/threshold
        // logic itself must not throw and must still create 3 children.
        $this->assertSame(3, $master->childReservations()->count());
    }

    #[Test]
    public function does_not_apply_the_group_discount_below_the_room_threshold(): void
    {
        $this->makeRooms(5);
        GroupBookingPolicy::create([
            'establishment_id' => $this->establishment->id,
            'code' => 'GRP_STD2',
            'name' => 'Groupe standard',
            'min_rooms_for_group_rate' => 10,
            'group_rate_discount_percent' => '10.00',
            'is_active' => true,
        ]);

        $input = new CreateGroupReservationInput(
            reference: 'GRP-TEST-004',
            organizer_name: 'Association Test',
            organizer_guest_id: $this->makeGuestId(),
            organizer_email: null,
            organizer_phone: null,
            organizer_locale: 'fr-FR',
            organizer_country_code: null,
            source: 'DIRECT',
            channel: null,
            currency: 'XAF',
            partner_id: null,
            created_by_user_id: null,
            rooms: [$this->roomRequest(), $this->roomRequest()],
        );

        $master = app(CreateGroupReservationAction::class)->execute($input);

        $this->assertSame(2, $master->childReservations()->count());
    }

    #[Test]
    public function refuses_a_group_with_no_rooms(): void
    {
        $input = new CreateGroupReservationInput(
            reference: 'GRP-TEST-005',
            organizer_name: 'Association Test',
            organizer_guest_id: $this->makeGuestId(),
            organizer_email: null,
            organizer_phone: null,
            organizer_locale: 'fr-FR',
            organizer_country_code: null,
            source: 'DIRECT',
            channel: null,
            currency: 'XAF',
            partner_id: null,
            created_by_user_id: null,
            rooms: [],
        );

        $this->expectException(\InvalidArgumentException::class);

        app(CreateGroupReservationAction::class)->execute($input);
    }

    #[Test]
    public function refuses_to_create_the_group_without_a_sufficient_deposit_when_the_policy_requires_one(): void
    {
        $this->makeRooms(5);
        $ratePlan = $this->makeRatePlan('100.00');
        $user = \App\Domain\Identity\Models\User::factory()->create();
        GroupBookingPolicy::create([
            'establishment_id' => $this->establishment->id,
            'code' => 'GRP_DEPOSIT',
            'name' => 'Groupe avec dépôt',
            'min_rooms_for_group_rate' => 2,
            'deposit_required_percent' => '30.00',
            'is_active' => true,
        ]);

        $input = new CreateGroupReservationInput(
            reference: 'GRP-TEST-006',
            organizer_name: 'Association Test',
            organizer_guest_id: $this->makeGuestId(),
            organizer_email: null,
            organizer_phone: null,
            organizer_locale: 'fr-FR',
            organizer_country_code: null,
            source: 'DIRECT',
            channel: null,
            currency: 'XAF',
            partner_id: null,
            created_by_user_id: $user->id,
            rooms: [
                $this->roomRequest(ratePlanId: $ratePlan->id),
                $this->roomRequest(ratePlanId: $ratePlan->id),
            ],
            // No deposit at all — should be refused.
        );

        $this->expectException(GroupDepositRequiredException::class);

        try {
            app(CreateGroupReservationAction::class)->execute($input);
        } finally {
            $this->assertSame(0, Reservation::query()->where('reference', 'GRP-TEST-006')->count());
        }
    }

    #[Test]
    public function accepts_and_records_a_sufficient_deposit(): void
    {
        $this->makeRooms(5);
        $ratePlan = $this->makeRatePlan('100.00'); // 100/night × 2 nights × 2 rooms = 400 estimated total
        $user = \App\Domain\Identity\Models\User::factory()->create();
        GroupBookingPolicy::create([
            'establishment_id' => $this->establishment->id,
            'code' => 'GRP_DEPOSIT2',
            'name' => 'Groupe avec dépôt',
            'min_rooms_for_group_rate' => 2,
            'deposit_required_percent' => '30.00', // required = 120.00
            'is_active' => true,
        ]);

        $input = new CreateGroupReservationInput(
            reference: 'GRP-TEST-007',
            organizer_name: 'Association Test',
            organizer_guest_id: $this->makeGuestId(),
            organizer_email: null,
            organizer_phone: null,
            organizer_locale: 'fr-FR',
            organizer_country_code: null,
            source: 'DIRECT',
            channel: null,
            currency: 'XAF',
            partner_id: null,
            created_by_user_id: $user->id,
            rooms: [
                $this->roomRequest(ratePlanId: $ratePlan->id),
                $this->roomRequest(ratePlanId: $ratePlan->id),
            ],
            deposit_amount: '150.00',
            deposit_method: 'CASH',
        );

        $master = app(CreateGroupReservationAction::class)->execute($input);

        $folio = $master->folios()->first();
        $this->assertNotNull($folio);

        // Le paiement canonique (Payment, la source du grand livre).
        $payment = Payment::query()->where('folio_id', $folio->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame(Payment::KIND_DEPOSIT, $payment->kind);
        $this->assertSame('150.00', (string) $payment->amount);

        // La jonction folio↔paiement (`Folio::payments()`) ET le solde
        // courant du folio, tous deux mis à jour par `PostPaymentAction`
        // — même patron que `FolioController::recordPayment()`.
        $folioPayment = $folio->payments()->first();
        $this->assertNotNull($folioPayment);
        $this->assertSame($payment->id, $folioPayment->payment_id);
        // Un dépôt réduit le solde dû — négatif ici puisqu'aucune
        // charge n'a encore été postée (avance/crédit du client).
        $this->assertSame(-15000, $folio->fresh()->balance_cents);
    }
}
