<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Audit\ObservesAuditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $workflow_definition_id
 * @property string|null $from_step_id
 * @property string|null $to_step_id
 * @property string $event
 * @property string $transition_type
 * @property array<string, mixed>|null $conditions
 * @property string|null $label
 * @property string $status
 */
class WorkflowTransition extends Model
{
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'workflow_transitions';

    protected $fillable = [
        'workflow_definition_id',
        'from_step_id',
        'to_step_id',
        'event',
        'transition_type',
        'conditions',
        'label',
        'status',
    ];

    protected $casts = [
        'conditions' => 'array',
    ];

    public const TYPE_SEQUENTIAL = 'sequential';
    public const TYPE_CONDITIONAL = 'conditional';
    public const TYPE_PARALLEL = 'parallel';

    public const EVENT_APPROVED = 'approved';
    public const EVENT_REJECTED = 'rejected';
    public const EVENT_SKIPPED = 'skipped';
    public const EVENT_TIMEOUT = 'timeout';
    public const EVENT_AUTO = 'auto';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public function workflowDefinition(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class);
    }

    public function fromStep(): BelongsTo
    {
        return $this->belongsTo(WorkflowStep::class, 'from_step_id');
    }

    public function toStep(): BelongsTo
    {
        return $this->belongsTo(WorkflowStep::class, 'to_step_id');
    }
}
