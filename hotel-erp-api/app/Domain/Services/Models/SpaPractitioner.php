<?php

declare(strict_types=1);

namespace App\Domain\Services\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 21 — Spa practitioner (masseur, esthéticien, coach).
 */
class SpaPractitioner extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const ROLE_MASSEUR = 'MASSEUR';
    public const ROLE_ESTHETICIEN = 'ESTHETICIEN';
    public const ROLE_COACH = 'COACH';
    public const ROLE_MAITRE_NAGEUR = 'MAITRE_NAGEUR';

    protected $table = 'spa_practitioners';

    protected $fillable = [
        'establishment_id', 'user_id', 'name', 'role',
        'available_from', 'available_until', 'off_days', 'is_active',
    ];

    protected $casts = [
        'off_days' => 'array',
        'is_active' => 'boolean',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }
}
