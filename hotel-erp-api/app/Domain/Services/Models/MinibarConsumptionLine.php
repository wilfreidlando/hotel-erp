<?php

declare(strict_types=1);

namespace App\Domain\Services\Models;

use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MinibarConsumptionLine extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'minibar_consumption_lines';

    protected $fillable = [
        'consumption_id', 'inventory_item_id', 'product_name',
        'quantity', 'unit_price', 'amount',
        'tax_id', 'tax_rate', 'tax_amount', 'currency',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'amount' => 'decimal:2',
        'tax_rate' => 'decimal:4',
        'tax_amount' => 'decimal:2',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function consumption(): BelongsTo
    {
        return $this->belongsTo(MinibarConsumption::class, 'consumption_id');
    }
}
