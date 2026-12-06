<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RunStep extends Model
{
    protected $fillable = [
        'run_id', 'node_id', 'app', 'action', 'status',
        'input', 'output', 'error', 'attempts', 'duration_ms', 'parent_step_id',
    ];

    protected $casts = [
        'input' => 'array',
        'output' => 'array',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(Run::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_step_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_step_id');
    }
}
