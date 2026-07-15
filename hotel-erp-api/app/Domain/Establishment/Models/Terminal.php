<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Models;

use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $establishment_id
 * @property string|null $department_id
 * @property string $name
 * @property string $type
 * @property string $device_id
 * @property string|null $platform
 * @property string|null $app_version
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $revoked_at
 * @property string|null $revoked_by
 * @property string|null $revocation_reason
 * @property \Illuminate\Support\Carbon|null $last_seen_at
 * @property string|null $last_seen_ip
 * @property int|null $sanctum_token_id
 * @property array<string, mixed>|null $capabilities
 */
class Terminal extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'terminals';

    protected $fillable = [
        'establishment_id',
        'department_id',
        'name',
        'type',
        'device_id',
        'platform',
        'app_version',
        'status',
        'revoked_at',
        'revoked_by',
        'revocation_reason',
        'last_seen_at',
        'last_seen_ip',
        'sanctum_token_id',
        'capabilities',
    ];

    protected $casts = [
        'capabilities' => 'array',
        'revoked_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_REVOKED = 'revoked';
    public const STATUS_LOST = 'lost';
    public const STATUS_DECOMMISSIONED = 'decommissioned';

    public const TYPE_RECEPTION = 'reception';
    public const TYPE_RESTAURANT_POS = 'restaurant_pos';
    public const TYPE_BAR_POS = 'bar_pos';
    public const TYPE_HOUSEKEEPING = 'housekeeping';
    public const TYPE_MAINTENANCE = 'maintenance';
    public const TYPE_CAISSE = 'caisse';
    public const TYPE_KIOSK = 'kiosk';
    public const TYPE_MANAGEMENT = 'management';

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isRevoked(): bool
    {
        return in_array($this->status, [self::STATUS_REVOKED, self::STATUS_LOST, self::STATUS_DECOMMISSIONED], true);
    }
}
