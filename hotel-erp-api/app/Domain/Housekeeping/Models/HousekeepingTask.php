<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Models;

use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Domain\Room\Models\Room;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Vol.1 §Module 15 — Housekeeping task.
 *
 * One row per room-to-clean assignment. Created by the daily planning
 * tool, picked up by an agent on the field, marked COMPLETED, then
 * inspected (gouvernante). Optional `maintenance_ticket_id` records
 * the anomaly that an agent flagged (Module 16).
 *
 * @property string $id
 * @property string $room_id
 * @property string $establishment_id
 * @property string|null $assigned_to_user_id
 * @property string|null $assigned_by_user_id
 * @property HousekeepingTaskStatus $status
 * @property HousekeepingTaskType $type
 * @property string $priority
 * @property \Illuminate\Support\Carbon $scheduled_date
 * @property string|null $scheduled_window_start
 * @property string|null $scheduled_window_end
 * @property \Illuminate\Support\Carbon|null $started_at
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property \Illuminate\Support\Carbon|null $inspected_at
 * @property string|null $inspected_by_user_id
 * @property int|null $actual_minutes
 * @property string|null $notes
 * @property string|null $inspection_notes
 * @property array<string, mixed>|null $products_used
 * @property string|null $maintenance_ticket_id
 */
class HousekeepingTask extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'housekeeping_tasks';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'room_id',
        'establishment_id',
        'assigned_to_user_id',
        'assigned_by_user_id',
        'status',
        'type',
        'priority',
        'scheduled_date',
        'scheduled_window_start',
        'scheduled_window_end',
        'started_at',
        'completed_at',
        'inspected_at',
        'inspected_by_user_id',
        'actual_minutes',
        'notes',
        'inspection_notes',
        'rework_count',
        'products_used',
        'maintenance_ticket_id',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'scheduled_window_start' => 'string',
        'scheduled_window_end' => 'string',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'inspected_at' => 'datetime',
        'actual_minutes' => 'integer',
        'products_used' => 'array',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Identity\Models\User::class, 'assigned_to_user_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Identity\Models\User::class, 'assigned_by_user_id');
    }

    public function inspectedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Identity\Models\User::class, 'inspected_by_user_id');
    }

    public function maintenanceTicket(): BelongsTo
    {
        return $this->belongsTo(MaintenanceTicket::class, 'maintenance_ticket_id');
    }

    /** Typed accessor — wraps the raw string. */
    public function statusEnum(): HousekeepingTaskStatus
    {
        return HousekeepingTaskStatus::from($this->status);
    }

    public function typeEnum(): HousekeepingTaskType
    {
        return HousekeepingTaskType::from($this->type);
    }

    /** `true` once the agent reports a maintenance anomaly. */
    protected function hasMaintenanceAnomaly(): Attribute
    {
        return Attribute::get(fn () => $this->maintenance_ticket_id !== null);
    }
}
