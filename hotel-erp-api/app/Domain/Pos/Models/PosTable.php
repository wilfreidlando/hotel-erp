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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * POS — Restaurant / Bar table on the floor plan.
 *
 * UUID v7 primary key, soft deletes, tenant-scoped. Changes to the
 * floor plan or seating capacity are audited via `ObservesAuditable`.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string|null $department_id
 * @property string|null $section
 * @property string $number
 * @property int $seats
 * @property float|null $position_x
 * @property float|null $position_y
 * @property string $status
 * @property bool $is_active
 */
class PosTable extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const STATUS_FREE = 'free';
    public const STATUS_OCCUPIED = 'occupied';
    public const STATUS_RESERVED = 'reserved';
    public const STATUS_DIRTY = 'dirty';

    protected $table = 'pos_tables';

    protected $fillable = [
        'establishment_id', 'department_id', 'section', 'number',
        'seats', 'position_x', 'position_y', 'status', 'is_active',
    ];

    protected $casts = [
        'seats' => 'integer',
        'position_x' => 'decimal:2',
        'position_y' => 'decimal:2',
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

    public function sales(): HasMany
    {
        return $this->hasMany(PosSale::class, 'table_id');
    }

    /** Free the table — called after settlement or transfer. */
    public function markFree(): void
    {
        $this->update(['status' => self::STATUS_FREE]);
    }

    public function markOccupied(): void
    {
        $this->update(['status' => self::STATUS_OCCUPIED]);
    }

    public function markDirty(): void
    {
        $this->update(['status' => self::STATUS_DIRTY]);
    }
}
