<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $establishment_id
 * @property string $name
 * @property string $trigger
 * @property string $content
 * @property string $language
 * @property string $status
 * @property array<string, mixed>|null $variables
 * @property array<string, mixed>|null $conditions
 * @property bool $is_default
 * @property array<string, mixed>|null $settings
 */
class SmsTemplate extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'sms_templates';

    protected $fillable = [
        'establishment_id',
        'name',
        'trigger',
        'content',
        'language',
        'status',
        'variables',
        'conditions',
        'is_default',
        'settings',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'variables' => 'array',
        'conditions' => 'array',
        'settings' => 'array',
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    public const MAX_LENGTH = 160;

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Establishment::class);
    }

    public function render(array $variables = []): string
    {
        $content = $this->content;

        foreach ($this->variables ?? [] as $key) {
            $value = $variables[$key] ?? '{{' . $key . '}}';
            $content = str_replace('{{' . $key . '}}', (string) $value, $content);
        }

        return $content;
    }

    public function getChunkCount(): int
    {
        return (int) ceil(mb_strlen($this->content) / self::MAX_LENGTH);
    }
}
