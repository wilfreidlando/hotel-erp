<?php

declare(strict_types=1);

namespace App\Domain\Pos\Models;

use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * POS — Sale adjustment trail (manager override log).
 *
 * Captures every manual change that affects the sale total:
 *   - DISCOUNT  : promotional or goodwill discount
 *   - COMP      : free item (100% off a line or the whole sale)
 *   - GRATUITY  : service charge added by the restaurant
 *   - TIP       : discretionary tip from the guest
 *
 * Every adjustment carries the authorizing manager id (ADR-0007 audit).
 */
class PosSaleAdjustment extends Model
{
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const KIND_DISCOUNT = 'DISCOUNT';
    public const KIND_COMP = 'COMP';
    public const KIND_GRATUITY = 'GRATUITY';
    public const KIND_TIP = 'TIP';

    protected $table = 'pos_sale_adjustments';

    protected $fillable = [
        'sale_id', 'line_id', 'kind', 'amount', 'reason',
        'authorizing_user_id', 'requested_by_user_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(PosSale::class, 'sale_id');
    }
}
