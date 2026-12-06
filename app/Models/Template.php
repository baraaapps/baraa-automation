<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Template extends Model
{
    protected $fillable = ['name', 'description', 'category', 'definition', 'is_system'];

    protected $casts = [
        'definition' => 'array',
        'is_system' => 'boolean',
    ];
}
