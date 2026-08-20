<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Models;

use App\Domain\Room\Models\Room;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Immutable record of a room-to-room-category move.
 *
 * Vol.1 §Module 3 Règle de gestion:
 *   "Un changement de catégorie d'une chambre doit conserver
 *    l'historique des tarifs appliqués."
 *
 * Each row carries the rate that was in effect at the time of
 * the move, so historical reporting (revenue per category,
 * revenue per room, etc.) stays accurate even after rate changes.
 *
 * @property string $id
 * @property string $room_id
 * @property string $establishment_id
 * @property string|null $previous_category_id
 * @property string $new_category_id
 * @property string|null $previous_base_rate
 * @property string $new_base_rate
 * @property string|null $changed_by_user_id
 * @property string|null $reason
 * @property Carbon $changed_at
 */
class RoomCategoryHistory extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'room_category_history';

    public $timestamps = true;

    protected $fillable = [
        'room_id',
        'establishment_id',
        'previous_category_id',
        'new_category_id',
        'previous_base_rate',
        'new_base_rate',
        'changed_by_user_id',
        'reason',
        'changed_at',
    ];

    protected $casts = [
        'previous_base_rate' => 'decimal:2',
        'new_base_rate' => 'decimal:2',
        'changed_at' => 'datetime',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function previousCategory(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'previous_category_id');
    }

    public function newCategory(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'new_category_id');
    }
}
