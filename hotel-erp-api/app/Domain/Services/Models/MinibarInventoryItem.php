<?php

declare(strict_types=1);

namespace App\Domain\Services\Models;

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
 * Module 17 — Minibar inventory item (per room category).
 *
 * The "expected quantity" is what should be in the room after a
 * housekeeping reset. The difference between expected and consumed
 * generates the minibar consumption declaration.
 */
class MinibarInventoryItem extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'minibar_inventory_items';

    protected $fillable = [
        'establishment_id', 'room_category_id', 'sku', 'product_name',
        'unit_price', 'tax_id', 'expected_quantity', 'image_url', 'is_active',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'expected_quantity' => 'integer',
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
