<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Models;

use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Pivot: user <-> establishment with role + active flag.
 */
class UserEstablishment extends Pivot
{
    use HasFactory;

    protected $table = 'user_establishment';

    public $incrementing = false;

    public $timestamps = true;

    protected $fillable = [
        'user_id',
        'establishment_id',
        'role',
        'department_id',
        'active',
        'joined_at',
        'left_at',
    ];

    protected $casts = [
        'active' => 'boolean',
        'joined_at' => 'datetime',
        'left_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<User, UserEstablishment>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Establishment, UserEstablishment>
     */
    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class, 'establishment_id');
    }
}
