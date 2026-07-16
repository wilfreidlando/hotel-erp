<?php

declare(strict_types=1);

namespace App\Domain\Guest\Models;

use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuestEmail extends Model
{
    use HasFactory;
    use HasUuids;

    public const KIND_PERSONAL = 'PERSONAL';
    public const KIND_BUSINESS = 'BUSINESS';

    protected $table = 'guest_emails';

    protected $fillable = [
        'guest_id', 'email', 'kind', 'is_primary', 'marketing_consent',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'marketing_consent' => 'boolean',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }
}
