<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Inventory\Enums\StockItemKind;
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
 * Inventory — Stock item (catalog).
 *
 * One logical SKU. Its physical whereabouts across warehouses are
 * tracked through {@see StockLevel}. Its default warehouse drives
 * the POS decrement (ADR-0029 §3).
 *
 * @property string $id
 * @property string $establishment_id
 * @property string|null $category_id
 * @property string|null $default_warehouse_id
 * @property string|null $default_supplier_id
 * @property string|null $tax_id
 * @property string $sku
 * @property string $name
 * @property string|null $description
 * @property StockItemKind $kind
 * @property string $unit
 * @property string|null $barcode
 * @property string $cost_price
 * @property string|null $sale_price
 * @property string $tax_rate
 * @property string $min_stock
 * @property string|null $max_stock
 * @property string $reorder_qty
 * @property string $valuation_method
 * @property bool $is_perishable
 * @property string|null $default_expiry_date
 * @property bool $track_lots
 * @property array|null $allergens
 * @property bool $is_active
 */
class StockItem extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'stock_items';

    protected $fillable = [
        'id', 'establishment_id', 'category_id', 'default_warehouse_id',
        'default_supplier_id', 'tax_id', 'sku', 'name', 'description',
        'kind', 'unit', 'barcode', 'cost_price', 'sale_price', 'tax_rate',
        'min_stock', 'max_stock', 'reorder_qty', 'valuation_method',
        'is_perishable', 'default_expiry_date', 'track_lots', 'allergens', 'is_active',
    ];

    protected $casts = [
        'kind' => StockItemKind::class,
        'cost_price' => 'decimal:4',
        'sale_price' => 'decimal:2',
        'tax_rate' => 'decimal:4',
        'min_stock' => 'decimal:3',
        'max_stock' => 'decimal:3',
        'reorder_qty' => 'decimal:3',
        'is_perishable' => 'boolean',
        'default_expiry_date' => 'date',
        'track_lots' => 'boolean',
        'is_active' => 'boolean',
        'allergens' => 'array',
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

    public function category(): BelongsTo
    {
        return $this->belongsTo(StockItemCategory::class, 'category_id');
    }

    public function defaultWarehouse(): BelongsTo
    {
        return $this->belongsTo(StockWarehouse::class, 'default_warehouse_id');
    }

    public function levels(): HasMany
    {
        return $this->hasMany(StockLevel::class, 'stock_item_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'stock_item_id')->orderByDesc('occurred_at');
    }
}
