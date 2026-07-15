<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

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
 * @property string $role_code
 * @property string $permission
 * @property string|null $resource_type
 * @property string $threshold_type
 * @property string|null $threshold_value
 * @property string|null $threshold_min
 * @property string|null $currency
 * @property string|null $context
 * @property string|null $approval_required_above
 * @property string $status
 * @property array<string, mixed>|null $conditions
 * @property array<string, mixed>|null $settings
 */
class RoleThreshold extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'role_thresholds';

    protected $fillable = [
        'establishment_id',
        'role_code',
        'permission',
        'resource_type',
        'threshold_type',
        'threshold_value',
        'threshold_min',
        'currency',
        'context',
        'approval_required_above',
        'status',
        'conditions',
        'settings',
    ];

    protected $casts = [
        'threshold_value' => 'decimal:4',
        'threshold_min' => 'decimal:4',
        'conditions' => 'array',
        'settings' => 'array',
    ];

    public const THRESHOLD_AMOUNT = 'amount';
    public const THRESHOLD_QUANTITY = 'quantity';
    public const THRESHOLD_PERCENTAGE = 'percentage';
    public const THRESHOLD_COUNT = 'count';

    public const CONTEXT_PER_RESERVATION = 'per_reservation';
    public const CONTEXT_DAILY_TOTAL = 'daily_total';
    public const CONTEXT_MONTHLY_TOTAL = 'monthly_total';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Establishment::class);
    }

    public function requiresApproval(float $amount): bool
    {
        if ($this->threshold_value === null) {
            return false;
        }

        return (float) $this->threshold_value > 0 && $amount > (float) $this->threshold_value;
    }

    public function isWithinThreshold(float $amount): bool
    {
        if ($this->threshold_min !== null && $amount < (float) $this->threshold_min) {
            return false;
        }

        if ($this->threshold_value !== null && $amount > (float) $this->threshold_value) {
            return false;
        }

        return true;
    }
}
