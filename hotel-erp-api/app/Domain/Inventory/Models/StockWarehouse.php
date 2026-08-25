<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Inventory\Enums\WarehouseKind;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Inventory — Stock warehouse (physical storage location).
 *
 * ADR-0027: a warehouse is a typed physical place. The `kind` is
 * the binding constraint for the BAR ↔ KITCHEN segregation rule.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property WarehouseKind $kind
 * @property string|null $address
 * @property bool $is_active
 */
class StockWarehouse extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'stock_warehouses';

    protected $fillable = [
        'id', 'establishment_id', 'code', 'name', 'kind', 'address', 'is_active',
    ];

    protected $casts = [
        'kind' => WarehouseKind::class,
        'is_active' => 'boolean',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    public function levels(): HasMany
    {
        return $this->hasMany(StockLevel::class, 'warehouse_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'warehouse_id');
    }
}
