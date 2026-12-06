<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemoOrder extends Model
{
    protected $fillable = ['order_number', 'customer_name', 'total', 'status', 'payload'];

    protected $casts = [
        'total' => 'decimal:2',
        'payload' => 'array',
    ];
}
