<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = ['name', 'label', 'permissions'];

    protected $casts = [
        'permissions' => 'array',
    ];

    public const PERMISSIONS = [
        'admin' => ['*'],
        'editor' => ['workflows.build', 'workflows.run', 'workflows.view', 'runs.view', 'templates.view'],
        'viewer' => ['workflows.view', 'runs.view', 'templates.view'],
    ];
}
