<?php

declare(strict_types=1);

namespace App\Domain\Pos\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * POS — Item catalog (dish / drink / other).
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $sku
 * @property string $name
 * @property string|null $description
 * @property string $kind
 * @property string $station
 * @property string $price
 * @property string $tax_rate
 * @property string|null $tax_id
 * @property array|null $allergens
 * @property bool $is_active
 * @property string|null $available_from
 * @property string|null $available_until
 */
class PosItem extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const KIND_DISH = 'DISH';
    public const KIND_DRINK = 'DRINK';
    public const KIND_OTHER = 'OTHER';

    protected $table = 'pos_items';

    protected $fillable = [
        'establishment_id', 'sku', 'name', 'description', 'kind', 'station',
        'price', 'tax_rate', 'tax_id', 'stock_item_id', 'allergens', 'is_active',
        'available_from', 'available_until',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'tax_rate' => 'decimal:4',
        'allergens' => 'array',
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

    public function tax(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Configuration\Models\Tax::class, 'tax_id');
    }
}
