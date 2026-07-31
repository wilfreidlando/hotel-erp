<?php

declare(strict_types=1);

namespace App\Domain\Notification\Models;

use App\Domain\Notification\Enums\NotificationType;
use App\Domain\Support\DomainEvent;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * M41 — Persistent notification log.
 *
 * The dispatcher writes one row per event the operator cares about.
 * Real-time delivery (Reverb broadcast) is layered on top via the
 * listeners; this table is the source of truth for the back-office
 * notification center.
 *
 * @property string $id
 * @property string $establishment_id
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
class Notification extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'notifications';

    protected $fillable = [
        'id', 'establishment_id', 'user_id', 'type',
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