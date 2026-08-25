<?php

declare(strict_types=1);

namespace App\Domain\Rate\Models;

use App\Domain\Configuration\Models\RatePeriod;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 8 — Prix plancher (M8-5/M8-3, D-077).
 *
 * Seuil de rentabilité en dessous duquel aucun tarif — de base, ajusté
 * par une plage tarifaire, par une règle de rendement, ou réduit par
 * une promotion — ne peut jamais descendre (M8-15, ADR-0060 §4).
 *
 * `rate_period_id` NULL = plancher valable toute l'année pour cette
 * catégorie. Une plage explicite prévaut sur le plancher "toute
 * l'année" quand les deux existent pour la même catégorie.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $room_category_id
 * @property string|null $rate_period_id
 * @property string $floor_price
 * @property string $currency
 */
class FloorPrice extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'rate_floor_prices';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'establishment_id',
        'room_category_id',
        'rate_period_id',
        'floor_price',
        'currency',
    ];

    protected $casts = [
        'floor_price' => 'decimal:4',
    ];

    public function newUniqueId(): string
    {
        return UuidV7::fresh();
    }

    public function roomCategory(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class);
    }

    public function ratePeriod(): BelongsTo
    {
        return $this->belongsTo(RatePeriod::class);
    }

    /**
     * Clamp: renvoie `$price` s'il est déjà au-dessus du plancher,
     * sinon le plancher. Jamais l'inverse — un plancher ne relève
     * jamais un prix, il ne fait que l'empêcher de descendre trop bas.
     */
    public function clamp(string $price): string
    {
        return bccomp($price, $this->floor_price, 4) < 0 ? (string) $this->floor_price : $price;
    }
}
