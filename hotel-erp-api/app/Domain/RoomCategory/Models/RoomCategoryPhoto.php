<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A photo belonging to a room category, with a display order
 * for the gallery.
 *
 * Tenant-scoped (ADR-0002): every row carries `establishment_id`,
 * the `BelongsToTenant` trait injects it from the active
 * TenancyContext on `creating`, and the matching PostgreSQL RLS
 * policy enforces it at the database layer.
 *
 * @property int $id
 * @property string $room_category_id
 * @property string $establishment_id
 * @property string $s3_url
 * @property int $display_order
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class RoomCategoryPhoto extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $table = 'room_category_photos';

    protected $fillable = [
        'room_category_id',
        'establishment_id',
        's3_url',
        'display_order',
    ];

    protected $casts = [
        'display_order' => 'integer',
    ];

    /**
     * @return BelongsTo<RoomCategory, RoomCategoryPhoto>
     */
    public function roomCategory(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class);
    }
}
