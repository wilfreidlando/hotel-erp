<?php

declare(strict_types=1);

namespace App\Domain\Support\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Support\Enums\SupportAuthorKind;
use App\Support\Audit\ObservesAuditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single message in a {@see SupportTicket} thread.
 *
 * Written by either the customer (first message + replies) or a
 * vendor staff member. `is_internal_note = true` flags a message
 * that the customer must NOT see (team-only note).
 *
 * @property string $id
 * @property string $ticket_id
 * @property string|null $author_user_id
 * @property SupportAuthorKind $author_kind
 * @property string $body
 * @property bool $is_internal_note
 */
class SupportMessage extends Model
{
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'support_messages';

    protected $fillable = [
        'ticket_id',
        'author_user_id',
        'author_kind',
        'body',
        'is_internal_note',
        'metadata',
    ];

    protected $casts = [
        'author_kind' => SupportAuthorKind::class,
        'is_internal_note' => 'boolean',
        'metadata' => 'array',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'ticket_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }
}
