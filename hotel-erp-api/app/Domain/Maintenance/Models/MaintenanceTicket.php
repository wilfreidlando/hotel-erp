<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Models;

use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Module 16 — Maintenance ticket.
 *
 * Tracks a maintenance issue affecting a single room. Opening a ticket
 * sets the room status to BLOCKED_MAINTENANCE. Closing the ticket
 * returns the room to VACANT_CLEAN (unless another ticket is still open
 * for the same room).
 *
 * @property string $id
 * @property string $room_id
 * @property string $establishment_id
 * @property string $status
 * @property string $priority
 * @property bool $is_critical        // Chantier 16 — M16-3 / M2-14
 * @property string|null $category
 * @property string $title
 * @property string $description
 * @property string $opened_by_user_id
 * @property string|null $assigned_to_user_id
 * @property string|null $closed_by_user_id
 * @property \Illuminate\Support\Carbon $opened_at
 * @property \Illuminate\Support\Carbon|null $resolved_at
 * @property \Illuminate\Support\Carbon|null $closed_at
 * @property string|null $resolution_note
 */
class MaintenanceTicket extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'maintenance_tickets';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'idempotency_key',
        'room_id',
        'establishment_id',
        'status',
        'priority',
        'is_critical',
        'category',
        'title',
        'description',
        'opened_by_user_id',
        'assigned_to_user_id',
        'closed_by_user_id',
        'opened_at',
        'resolved_at',
        'closed_at',
        'resolution_note',
    ];

    protected $casts = [
        'opened_at' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
        // Chantier 16 — Vague 2 (M2-14) : la criticité est un
        // booléen strict, jamais null. `false` pour les pannes
        // ordinaires (ampoule grillée, etc.), `true` pour les
        // pannes sécurité / hygiène qui bloquent la chambre.
        'is_critical' => 'boolean',
    ];

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Room\Models\Room::class, 'room_id');
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Identity\Models\User::class, 'opened_by_user_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Identity\Models\User::class, 'closed_by_user_id');
    }

    /** Chantier 9 — M16-7/M16-13 : pièces détachées consommées. */
    public function parts(): HasMany
    {
        return $this->hasMany(MaintenanceTicketPart::class, 'maintenance_ticket_id');
    }

    public function statusEnum(): MaintenanceTicketStatus
    {
        return MaintenanceTicketStatus::from($this->status);
    }

    public function priorityEnum(): MaintenancePriority
    {
        return MaintenancePriority::from($this->priority);
    }
}
