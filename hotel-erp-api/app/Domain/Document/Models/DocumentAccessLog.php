<?php

declare(strict_types=1);

namespace App\Domain\Document\Models;

use App\Domain\Identity\Models\User;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trace append-only d'une action sur un document (M39-11).
 *
 * Toute consultation / dépose / anonymisation produit une ligne ici.
 * Pas de `updated_at`, pas de `deleted_at`. Le GRANT au rôle `app_user`
 * est `SELECT, INSERT` seulement (cf. migration 000004).
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $document_id
 * @property string|null $version_id
 * @property string|null $actor_id
 * @property string|null $terminal_id
 * @property string $action
 * @property string|null $reason
 * @property string|null $request_id
 */
class DocumentAccessLog extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'document_access_logs';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'establishment_id',
        'document_id',
        'version_id',
        'actor_id',
        'terminal_id',
        'action',
        'reason',
        'request_id',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public const ACTION_VIEWED = 'viewed';

    public const ACTION_DOWNLOADED = 'downloaded';

    public const ACTION_ANONYMISED = 'anonymised';

    public const ACTION_SIGNED = 'signed';

    public const ACTION_STORED = 'stored';

    public const ACTION_ANONYMISED_ALREADY = 'anonymised_already';

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
