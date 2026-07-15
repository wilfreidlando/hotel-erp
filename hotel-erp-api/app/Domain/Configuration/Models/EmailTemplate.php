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
 * @property string $subject
 * @property string $body_text
 * @property string $body_html
 * @property string $language
 * @property string|null $from_name
 * @property string|null $from_address
 * @property string|null $reply_to
 * @property string $status
 * @property array<string, mixed>|null $variables
 * @property array<string, mixed>|null $conditions
 * @property bool $is_default
 * @property array<string, mixed>|null $settings
 */
class EmailTemplate extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'email_templates';

    protected $fillable = [
        'establishment_id',
        'name',
        'trigger',
        'subject',
        'body_text',
        'body_html',
        'language',
        'from_name',
        'from_address',
        'reply_to',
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

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Establishment::class);
    }

    public function renderSubject(array $variables = []): string
    {
        return $this->renderString($this->subject, $variables);
    }

    public function renderBody(array $variables = []): string
    {
        return $this->renderString($this->body_text, $variables);
    }

    public function renderHtml(array $variables = []): string
    {
        return $this->renderString($this->body_html, $variables);
    }

    private function renderString(string $template, array $variables): string
    {
        $content = $template;

        foreach ($this->variables ?? [] as $key) {
            $value = $variables[$key] ?? '{{' . $key . '}}';
            $content = str_replace('{{' . $key . '}}', (string) $value, $content);
        }

        return $content;
    }
}
