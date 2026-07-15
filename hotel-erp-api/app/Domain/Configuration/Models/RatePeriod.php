<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $establishment_id
 * @property string $name
 * @property string $code
 * @property string $season
 * @property \Carbon\Carbon $start_date
 * @property \Carbon\Carbon $end_date
 * @property int $priority
 * @property string $adjustment_percent
 * @property bool $is_override
 * @property string $status
 * @property array<int>|null $day_of_week_override
 * @property array<string, mixed>|null $settings
 */
class RatePeriod extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'rate_periods';

    protected $fillable = [
        'establishment_id',
        'name',
        'code',
        'season',
        'start_date',
        'end_date',
        'priority',
        'adjustment_percent',
        'is_override',
        'status',
        'day_of_week_override',
        'settings',
    ];

    protected $casts = [
        'priority' => 'integer',
        'adjustment_percent' => 'decimal:2',
        'is_override' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
        'day_of_week_override' => 'array',
        'settings' => 'array',
    ];

    public const SEASON_HIGH = 'high';
    public const SEASON_LOW = 'low';
    public const SEASON_SHOULDER = 'shoulder';
    public const SEASON_EVENT = 'event';
    public const SEASON_SPECIAL = 'special';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Establishment::class);
    }

    public function isActiveOn(\DateTimeInterface $date): bool
    {
        return $date >= $this->start_date && $date <= $this->end_date;
    }

    public function appliesToDayOfWeek(int $dayOfWeek): bool
    {
        if ($this->day_of_week_override === null) {
            return true;
        }

        return in_array($dayOfWeek, $this->day_of_week_override, true);
    }
}
