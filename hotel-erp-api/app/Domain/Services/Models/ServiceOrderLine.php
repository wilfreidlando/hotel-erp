<?php

declare(strict_types=1);

namespace App\Domain\Services\Models;

use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Service order line — shared between room service, laundry, etc.
 * For laundry, the `modifiers` field carries the service kind
 * (STANDARD / EXPRESS / DRY_CLEANING / IRONING) + color.
 */
class ServiceOrderLine extends Model
{
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'service_order_lines';

    protected $fillable = [
        'order_id', 'item_id', 'item_name', 'unit_price', 'quantity',
        'amount', 'tax_id', 'tax_rate', 'tax_amount', 'currency', 'stock_item_id',
        'modifiers', 'notes', 'sort_order',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'quantity' => 'decimal:2',
        'amount' => 'decimal:2',
        'tax_rate' => 'decimal:4',
        'tax_amount' => 'decimal:2',
        'modifiers' => 'array',
        'sort_order' => 'integer',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'order_id');
    }
}

