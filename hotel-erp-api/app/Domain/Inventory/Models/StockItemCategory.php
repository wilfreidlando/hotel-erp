<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Models;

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
 * Inventory — Stock item category (hierarchical).
 *
 * Two-level hierarchy: parent categories (e.g. "Boissons") and
 * sub-categories (e.g. "Boissons alcoolisées"). Used for analytics
 * dashboards and default-kind propagation.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string|null $parent_id
 * @property string $code
 * @property string $name
 * @property StockItemKind $kind
 */
class StockItemCategory extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'stock_item_categories';

    protected $fillable = [
        'id', 'establishment_id', 'parent_id', 'code', 'name', 'kind',
    ];

    protected $casts = [
        'kind' => StockItemKind::class,
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockItem::class, 'category_id');
    }
}
