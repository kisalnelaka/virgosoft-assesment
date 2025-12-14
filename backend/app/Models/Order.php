<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    // Avoid “magic numbers” in business logic.
    public const STATUS_OPEN = 1;
    public const STATUS_FILLED = 2;
    public const STATUS_CANCELLED = 3;

    protected $fillable = [
        'user_id','symbol','side','price','amount','locked_usd','status'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'amount' => 'decimal:8',
        'locked_usd' => 'decimal:2',
    ];
}
