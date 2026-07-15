<?php

declare(strict_types=1);

namespace App\Domain\Integration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row in the rolling health-check log of a third-party
 * integration. The TestConnectionAction writes a row after each
 * probe; a separate job (out of scope here) triggers periodic
 * probes.
 *
 * Used by the alerting layer to surface "dégradé" status when
 * a configurable number of consecutive checks fail.
 *
 * @property string $id
 * @property string $integration_id
 * @property string $establishment_id
 * @property string $status                          ok | slow | error
 * @property int|null $latency_ms
 * @property int|null $http_status
 * @property string|null $error_message
 * @property \Illuminate\Support\Carbon $checked_at
 */
class IntegrationHealthCheck extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'integration_health_checks';

    protected $fillable = [
        'integration_id',
        'establishment_id',
        'status',
        'latency_ms',
        'http_status',
        'error_message',
        'checked_at',
    ];

    protected $casts = [
        'latency_ms' => 'integer',
        'http_status' => 'integer',
        'checked_at' => 'datetime',
    ];

    public const STATUS_OK = 'ok';
    public const STATUS_SLOW = 'slow';
    public const STATUS_ERROR = 'error';

    public function integration(): BelongsTo
    {
        return $this->belongsTo(Integration::class);
    }
}
