<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property string|null $color
 * @property bool $is_operational
 * @property array<string, mixed>|null $settings
 */
class Department extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'departments';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'color',
        'is_operational',
        'settings',
    ];

    protected $casts = [
        'is_operational' => 'boolean',
        'settings' => 'array',
    ];

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    public function terminals(): HasMany
    {
        return $this->hasMany(Terminal::class);
    }
}
