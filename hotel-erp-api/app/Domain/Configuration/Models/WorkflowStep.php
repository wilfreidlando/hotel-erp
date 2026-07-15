<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Audit\ObservesAuditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $workflow_definition_id
 * @property string $name
 * @property int $step_order
 * @property string $step_type
 * @property string|null $approver_type
 * @property string|null $approver_id
 * @property string|null $approver_department_id
 * @property array<string, mixed>|null $step_config
 * @property array<string, mixed>|null $conditions
 * @property int|null $timeout_hours
 * @property string|null $escalate_to
 * @property string $status
 */
class WorkflowStep extends Model
{
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'workflow_steps';

    protected $fillable = [
        'workflow_definition_id',
        'name',
        'step_order',
        'step_type',
        'approver_type',
        'approver_id',
        'approver_department_id',
        'step_config',
        'conditions',
        'timeout_hours',
        'escalate_to',
        'status',
    ];

    protected $casts = [
        'step_order' => 'integer',
        'timeout_hours' => 'integer',
        'step_config' => 'array',
        'conditions' => 'array',
    ];

    public const TYPE_APPROVAL = 'approval';
    public const TYPE_NOTIFICATION = 'notification';
    public const TYPE_CONDITION = 'condition';
    public const TYPE_ACTION = 'action';
    public const TYPE_EXTERNAL = 'external';

    public const APPROVER_ROLE = 'role';
    public const APPROVER_USER = 'user';
    public const APPROVER_DEPARTMENT_HEAD = 'department_head';
    public const APPROVER_MANAGER = 'manager';
    public const APPROVER_SPECIFIC = 'specific';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public function workflowDefinition(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class);
    }

    public function outgoingTransitions(): HasMany
    {
        return $this->hasMany(WorkflowTransition::class, 'from_step_id');
    }

    public function incomingTransitions(): HasMany
    {
        return $this->hasMany(WorkflowTransition::class, 'to_step_id');
    }

    public function requiresApproval(): bool
    {
        return $this->step_type === self::TYPE_APPROVAL;
    }

    public function isTimedOut(\DateTimeInterface $createdAt): bool
    {
        if ($this->timeout_hours === null) {
            return false;
        }

        return $createdAt->modify("+{$this->timeout_hours} hours") < now();
    }
}
