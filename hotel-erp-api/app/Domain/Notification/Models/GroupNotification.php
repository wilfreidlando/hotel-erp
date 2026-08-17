<?php

declare(strict_types=1);

namespace App\Domain\Notification\Models;

use App\Domain\Notification\Enums\NotificationType;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToGroup;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * SA-É2 (SA-11) — canal de notification propre au groupe. Voir
 * ADR-0035 : distinct de {@see Notification} (scopée établissement),
 * jamais destiné à porter un fait d'exploitation.
 *
 * @property string $id
 * @property string $group_id
 * @property string $user_id
 * @property NotificationType $type
 * @property string $title
 * @property string $body
 * @property array|null $payload
 * @property string $severity
 * @property string|null $route
 * @property \Illuminate\Support\Carbon|null $read_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class GroupNotification extends Model
{
    use BelongsToGroup;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'group_notifications';

    protected $fillable = [
        'id', 'group_id', 'user_id', 'type',
        'title', 'body', 'payload', 'severity', 'route',
        'read_at',
    ];

    protected $casts = [
        'type' => NotificationType::class,
        'payload' => 'array',
        'read_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function markAsRead(): void
    {
        if ($this->read_at === null) {
            $this->update(['read_at' => now()]);
        }
    }
}
