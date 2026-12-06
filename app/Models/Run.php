<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Run extends Model
{
    /** Set by WorkflowEngine when a webhook_response node runs (not persisted). */
    public ?string $webhookResponse = null;

    protected $fillable = [
        'workflow_id', 'version', 'trigger_type', 'status',
        'started_at', 'finished_at', 'duration_ms', 'payload', 'error',
    ];

    protected $casts = [
        'payload' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(RunStep::class);
    }
}
