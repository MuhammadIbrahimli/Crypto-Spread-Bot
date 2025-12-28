<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alert extends Model {
    use HasFactory;

    protected $fillable = [
        'symbol',
        'buy_exchange',
        'sell_exchange',
        'buy_price',
        'sell_price',
        'profit_percent',
        'notified',
    ];

    protected $casts = [
        'buy_price' => 'decimal:8',
        'sell_price' => 'decimal:8',
        'profit_percent' => 'decimal:4',
        'notified' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
