<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Equipment item that can be associated with a room category.
 *
 * @property int $id
 * @property string $name
 * @property string $category
 * @property string|null $icon
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Equipment extends Model
{
    use HasFactory;

    protected $table = 'equipment';

    protected $fillable = [
        'name',
        'category',
        'icon',
    ];

    public const CATEGORY_HOUSEKEEPING = 'housekeeping';
    public const CATEGORY_ELECTRONICS = 'electronics';
    public const CATEGORY_OTHER = 'other';

    /**
     * Room categories that have this equipment.
     *
     * @return BelongsToMany<RoomCategory>
     */
    public function roomCategories(): BelongsToMany
    {
        return $this->belongsToMany(RoomCategory::class, 'room_category_equipment')
            ->withPivot('id')
            ->withTimestamps();
    }
}
