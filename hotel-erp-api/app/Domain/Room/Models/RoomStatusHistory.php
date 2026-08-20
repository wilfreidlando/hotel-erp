<?php

declare(strict_types=1);

namespace App\Domain\Room\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Immutable audit log of room status transitions.
 *
 * One record per status change. This table is append-only —
 * no updates, no deletes. BelongsToTenant for RLS scoping.
 *
 * @property string $id
 * @property string $room_id
 * @property string $establishment_id
 * @property string|null $previous_status
 * @property string $new_status
 * @property string|null $changed_by_user_id
 * @property string|null $terminal_id
 * @property string|null $reason
 * @property Carbon $changed_at
 */
class RoomStatusHistory extends Model
{
    use HasUuids;

    protected $table = 'room_status_history';

    // Immutable — never update or delete history records
    public const UPDATED_AT = null;

    protected $fillable = [
        'room_id',
        'establishment_id',
        'previous_status',
        'new_status',
        'changed_by_user_id',
        'terminal_id',
        'reason',
        'transition_kind',
        'changed_at',
    ];

    protected $casts = [
        'previous_status' => RoomStatus::class,
        'new_status' => RoomStatus::class,
        'changed_at' => 'datetime',
    ];

    /**
     * Relationship: the room this history entry belongs to.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
