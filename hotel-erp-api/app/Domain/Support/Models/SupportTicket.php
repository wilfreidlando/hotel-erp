<?php

declare(strict_types=1);

namespace App\Domain\Support\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use App\Domain\Support\Enums\SupportTicketCategory;
use App\Domain\Support\Enums\SupportTicketPriority;
use App\Domain\Support\Enums\SupportTicketStatus;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A customer support ticket (Sprint 6B-3).
 *
 * Belongs to a Group (always) and optionally an Establishment
 * (the specific hotel the issue concerns). The ticket carries
 * a subject, a category, a priority, a status and SLA tracking
 * timestamps. The conversation thread lives in
 * {@see SupportMessage}.
 *
 * @property string $id
 * @property string $group_id
 * @property string|null $establishment_id
 * @property string $created_by_user_id
 * @property string|null $assigned_to_user_id
 * @property string $subject
 * @property SupportTicketCategory $category
 * @property SupportTicketStatus $status
 * @property SupportTicketPriority $priority
 * @property \Illuminate\Support\Carbon|null $first_response_at
 * @property \Illuminate\Support\Carbon|null $resolved_at
 * @property \Illuminate\Support\Carbon|null $closed_at
 * @property \Illuminate\Support\Carbon|null $last_message_at
 */
class SupportTicket extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'support_tickets';

    protected $fillable = [
        'group_id',
        'establishment_id',
        'created_by_user_id',
        'assigned_to_user_id',
        'subject',
        'category',
        'status',
        'priority',
        'first_response_at',
        'resolved_at',
        'closed_at',
        'last_message_at',
        'metadata',
    ];

    protected $casts = [
        'category' => SupportTicketCategory::class,
        'status' => SupportTicketStatus::class,
        'priority' => SupportTicketPriority::class,
        'first_response_at' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
        'last_message_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class, 'ticket_id')->orderBy('created_at');
    }

    /** Is the ticket still considered open (vendor can still reply)? */
    public function isOpen(): bool
    {
        return ! in_array($this->status, [
            SupportTicketStatus::RESOLVED,
            SupportTicketStatus::CLOSED,
        ], true);
    }

    /** First-message SLA breach — a customer ticket must be answered
     *  within 24h on the Enterprise plan (computed at view time). */
    public function firstResponseSlaBreached(): bool
    {
        if ($this->first_response_at !== null) {
            return false;
        }
        return $this->created_at?->lt(now()->subDay()) ?? false;
    }
}
