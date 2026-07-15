<?php

declare(strict_types=1);

namespace Tests\Unit\Establishment;

use App\Domain\Establishment\Models\Brand;
use App\Domain\Establishment\Models\Department;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Establishment\Models\Terminal;
use App\Domain\Establishment\Models\UserEstablishment;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pure model unit tests for the Establishment bounded context.
 *
 * These do NOT use the database (except where RefreshDatabase is
 * present) — they check traits, constants, casts, and relationship
 * wiring.
 */
final class ModelsTest extends TestCase
{
    use RefreshDatabase;

    // ─── Group ────────────────────────────────────────────────────────────────

    #[Test]
    public function group_uses_uuid_and_soft_deletes(): void
    {
        $this->assertContains(HasUuids::class, class_uses(Group::class));
        $this->assertContains(SoftDeletes::class, class_uses(Group::class));
    }

    #[Test]
    public function group_has_brands_and_establishments_relations(): void
    {
        $group = new Group();

        $this->assertInstanceOf(HasMany::class, $group->brands());
        $this->assertInstanceOf(HasMany::class, $group->establishments());
    }

    // ─── Brand ────────────────────────────────────────────────────────────────

    #[Test]
    public function brand_uses_uuid_and_soft_deletes(): void
    {
        $this->assertContains(HasUuids::class, class_uses(Brand::class));
        $this->assertContains(SoftDeletes::class, class_uses(Brand::class));
    }

    #[Test]
    public function brand_belongs_to_group(): void
    {
        $brand = new Brand();

        $this->assertInstanceOf(BelongsTo::class, $brand->group());
    }

    #[Test]
    public function brand_charter_is_cast_to_array(): void
    {
        $brand = new Brand();
        $this->assertSame('array', $brand->getCasts()['charter']);
    }

    // ─── Establishment ────────────────────────────────────────────────────────

    #[Test]
    public function establishment_uses_uuid_and_soft_deletes_and_belongs_to_tenant(): void
    {
        $traits = class_uses(Establishment::class);
        $this->assertContains(HasUuids::class, $traits);
        $this->assertContains(SoftDeletes::class, $traits);
        $this->assertContains(\App\Support\Tenancy\BelongsToTenant::class, $traits);
    }

    #[Test]
    public function establishment_exposes_status_constants(): void
    {
        $this->assertSame('draft', Establishment::STATUS_DRAFT);
        $this->assertSame('active', Establishment::STATUS_ACTIVE);
        $this->assertSame('paused', Establishment::STATUS_PAUSED);
        $this->assertSame('archived', Establishment::STATUS_ARCHIVED);
    }

    #[Test]
    public function establishment_is_active_returns_true_for_active_status(): void
    {
        $est = new Establishment(['status' => Establishment::STATUS_ACTIVE]);
        $this->assertTrue($est->isActive());

        $est->status = Establishment::STATUS_PAUSED;
        $this->assertFalse($est->isActive());
    }

    #[Test]
    public function establishment_relations_are_wired(): void
    {
        $est = new Establishment();
        $this->assertInstanceOf(BelongsTo::class, $est->group());
        $this->assertInstanceOf(BelongsTo::class, $est->brand());
        $this->assertInstanceOf(HasMany::class, $est->departments());
        $this->assertInstanceOf(HasMany::class, $est->terminals());
        $this->assertInstanceOf(HasMany::class, $est->members());
    }

    #[Test]
    public function establishment_address_and_coordinates_are_casts(): void
    {
        $est = new Establishment();
        $this->assertSame('array', $est->getCasts()['address']);
        $this->assertSame('array', $est->getCasts()['coordinates']);
        $this->assertSame('array', $est->getCasts()['settings']);
    }

    // ─── Department ───────────────────────────────────────────────────────────

    #[Test]
    public function department_is_tenant_scoped_and_uses_soft_deletes(): void
    {
        $traits = class_uses(Department::class);
        $this->assertContains(HasUuids::class, $traits);
        $this->assertContains(SoftDeletes::class, $traits);
        $this->assertContains(\App\Support\Tenancy\BelongsToTenant::class, $traits);
    }

    #[Test]
    public function department_belongs_to_establishment(): void
    {
        $dept = new Department();
        $this->assertInstanceOf(BelongsTo::class, $dept->establishment());
    }

    #[Test]
    public function department_is_operational_is_boolean_cast(): void
    {
        $dept = new Department();
        $this->assertSame('boolean', $dept->getCasts()['is_operational']);
    }

    // ─── Terminal ─────────────────────────────────────────────────────────────

    #[Test]
    public function terminal_exposes_status_constants(): void
    {
        $this->assertSame('active', Terminal::STATUS_ACTIVE);
        $this->assertSame('revoked', Terminal::STATUS_REVOKED);
        $this->assertSame('lost', Terminal::STATUS_LOST);
        $this->assertSame('decommissioned', Terminal::STATUS_DECOMMISSIONED);
    }

    #[Test]
    public function terminal_exposes_type_constants(): void
    {
        $this->assertSame('reception', Terminal::TYPE_RECEPTION);
        $this->assertSame('restaurant_pos', Terminal::TYPE_RESTAURANT_POS);
        $this->assertSame('bar_pos', Terminal::TYPE_BAR_POS);
        $this->assertSame('housekeeping', Terminal::TYPE_HOUSEKEEPING);
        $this->assertSame('maintenance', Terminal::TYPE_MAINTENANCE);
        $this->assertSame('caisse', Terminal::TYPE_CAISSE);
        $this->assertSame('kiosk', Terminal::TYPE_KIOSK);
        $this->assertSame('management', Terminal::TYPE_MANAGEMENT);
    }

    #[Test]
    public function terminal_is_tenant_scoped(): void
    {
        $traits = class_uses(Terminal::class);
        $this->assertContains(\App\Support\Tenancy\BelongsToTenant::class, $traits);
    }

    #[Test]
    public function terminal_is_active_and_is_revoked(): void
    {
        $active = new Terminal(['status' => Terminal::STATUS_ACTIVE]);
        $revoked = new Terminal(['status' => Terminal::STATUS_REVOKED]);
        $lost = new Terminal(['status' => Terminal::STATUS_LOST]);
        $decom = new Terminal(['status' => Terminal::STATUS_DECOMMISSIONED]);
        $paused = new Terminal(['status' => 'paused']);

        $this->assertTrue($active->isActive());
        $this->assertFalse($active->isRevoked());

        $this->assertFalse($revoked->isActive());
        $this->assertTrue($revoked->isRevoked());

        $this->assertTrue($lost->isRevoked());
        $this->assertTrue($decom->isRevoked());

        $this->assertFalse($paused->isActive());
        $this->assertFalse($paused->isRevoked());
    }

    #[Test]
    public function terminal_capabilities_is_array_cast(): void
    {
        $t = new Terminal();
        $this->assertSame('array', $t->getCasts()['capabilities']);
        $this->assertSame('datetime', $t->getCasts()['revoked_at']);
    }

    // ─── UserEstablishment ────────────────────────────────────────────────────

    #[Test]
    public function user_establishment_is_a_pivot_with_timestamps(): void
    {
        $pivot = new UserEstablishment();
        $this->assertInstanceOf(Pivot::class, $pivot);
        $this->assertTrue($pivot->timestamps);
        $this->assertFalse($pivot->incrementing);
    }

    #[Test]
    public function user_establishment_active_is_boolean_cast(): void
    {
        $pivot = new UserEstablishment();
        $this->assertSame('boolean', $pivot->getCasts()['active']);
        $this->assertSame('datetime', $pivot->getCasts()['joined_at']);
        $this->assertSame('datetime', $pivot->getCasts()['left_at']);
    }
}
