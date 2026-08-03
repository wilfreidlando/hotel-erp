<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models\Executions;

use App\Domain\Configuration\Models\WorkflowStep;
use App\Support\Audit\ObservesAuditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sprint M3 — Workflow step log (ADR-0007 append-only).
 *
 * One row per state transition or operator action during a workflow
 * execution. Used by the operator UI to render a timeline ("who
 * approved/rejected this step, when, with what comment?").
 */
class WorkflowStepLog extends Model
{
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'workflow_step_logs';

    public $timestamps = false; // single `occurred_at` column

    protected $fillable = [
        'workflow_execution_id',
        'workflow_step_id',
        'establishment_id',
        'from_status',
        'to_status',
        'event',
        'actor_id',
        'payload',
        'notes',
        'occurred_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'occurred_at' => 'datetime',
    ];

    public function execution(): BelongsTo
    {
        return $this->belongsTo(WorkflowExecution::class, 'workflow_execution_id');
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(WorkflowStep::class, 'workflow_step_id');
    }
}
