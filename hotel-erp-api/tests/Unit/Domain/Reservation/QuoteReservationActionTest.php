<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Reservation;

use App\Domain\Configuration\Models\Tax;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Rate\Models\DailyRate;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Rate\Models\RatePlanType;
use App\Domain\Reservation\Actions\Inputs\QuoteRequestInput;
use App\Domain\Reservation\Actions\QuoteReservationAction;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Support\Ids\UuidV7;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Unit tests for {@see QuoteReservationAction}.
 *
 * The action reads the rate plan + per-day overrides + active taxes,
 * so the test scaffolds a minimal plan/category/tax setup before
 * exercising the quote.
 */
final class QuoteReservationActionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('tenancy.disabled', true);
    }

    #[Test]
    public function returns_breakdown_for_a_three_night_stay(): void
    {
        $establishment = Establishment::factory()->create();
        $category = RoomCategory::factory()->create([
            'establishment_id' => $establishment->id,
            'base_rate' => 100,
        ]);
        $plan = RatePlan::factory()->bar()->create([
            'establishment_id' => $establishment->id,
            'code' => 'BAR',
            'name' => 'Best Available Rate',
            'base_rate' => 100,
            'currency' => 'EUR',
            'valid_from' => '2026-01-01',
            'valid_to' => null,
            'min_stay' => 1,
            'max_stay' => 30,
        ]);
        $this->attachRoomCategory($plan, $category, $establishment->id);

        Tax::factory()->vat()->create([
            'establishment_id' => $establishment->id,
            'rate' => 0.20,
            'is_inclusive' => false,
        ]);

        $result = app(QuoteReservationAction::class)->execute(new QuoteRequestInput(
            rate_plan_id: $plan->id,
            room_category_id: $category->id,
            check_in_date: CarbonImmutable::parse('2026-08-01'),
            check_out_date: CarbonImmutable::parse('2026-08-04'),
            adults: 2,
            children: 0,
        ));

        $this->assertSame(3, $result['nights']);
        $this->assertSame('EUR', $result['currency']);
        $this->assertSame('300.00', $result['subtotal']);
        $this->assertSame('60.00', $result['tax_total']);
        $this->assertSame('360.00', $result['grand_total']);
        $this->assertCount(3, $result['nights_breakdown']);
        $this->assertSame($plan->id, $result['rate_plan']['id']);
        $this->assertCount(1, $result['taxes']);
        $this->assertSame('VAT', $result['taxes'][0]['code']);
    }

    #[Test]
    public function uses_daily_rate_override_when_present(): void
    {
        $establishment = Establishment::factory()->create();
        $category = RoomCategory::factory()->create([
            'establishment_id' => $establishment->id,
            'base_rate' => 100,
        ]);
        $plan = RatePlan::factory()->bar()->create([
            'establishment_id' => $establishment->id,
            'code' => 'BAR',
            'base_rate' => 100,
            'currency' => 'EUR',
            'valid_from' => '2026-01-01',
            'min_stay' => 1,
            'max_stay' => 30,
        ]);
        $this->attachRoomCategory($plan, $category, $establishment->id);

        // Override for the middle night: 150 instead of 100.
        DailyRate::factory()->create([
            'establishment_id' => $establishment->id,
            'rate_plan_id' => $plan->id,
            'room_category_id' => $category->id,
            'rate_date' => '2026-08-02',
            'price' => 150,
            'currency' => 'EUR',
        ]);

        $result = app(QuoteReservationAction::class)->execute(new QuoteRequestInput(
            rate_plan_id: $plan->id,
            room_category_id: $category->id,
            check_in_date: CarbonImmutable::parse('2026-08-01'),
            check_out_date: CarbonImmutable::parse('2026-08-04'),
            adults: 1,
            children: 0,
        ));

        $this->assertSame('350.00', $result['subtotal']);
        $rows = $result['nights_breakdown'];
        $this->assertSame('100.00', $rows[0]['price']);
        $this->assertSame('base_rate', $rows[0]['source']);
        $this->assertSame('150.00', $rows[1]['price']);
        $this->assertSame('daily_rate', $rows[1]['source']);
    }

    #[Test]
    public function throws_when_rate_plan_missing(): void
    {
        $input = new QuoteRequestInput(
            rate_plan_id: '00000000-0000-7000-8000-000000000000',
            room_category_id: '00000000-0000-7000-8000-000000000001',
            check_in_date: CarbonImmutable::parse('2026-08-01'),
            check_out_date: CarbonImmutable::parse('2026-08-04'),
            adults: 1,
            children: 0,
        );

        $this->expectException(\App\Domain\Rate\Exceptions\RatePlanNotFoundException::class);
        app(QuoteReservationAction::class)->execute($input);
    }

    /**
     * Insert directly into the rate_plan_room_categories pivot since
     * it carries a non-auto UUID PK without a pivot model class.
     */
    private function attachRoomCategory(RatePlan $plan, RoomCategory $category, string $establishmentId): void
    {
        DB::table('rate_plan_room_categories')->insert([
            'id' => UuidV7::fresh(),
            'rate_plan_id' => $plan->id,
            'room_category_id' => $category->id,
            'establishment_id' => $establishmentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
