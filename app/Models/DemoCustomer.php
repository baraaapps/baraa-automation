<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemoCustomer extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'payload'];

    protected $casts = [
        'payload' => 'array',
    ];
}
