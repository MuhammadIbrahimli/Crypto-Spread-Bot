<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Price extends Model {
    use HasFactory;

    protected $fillable = [
        'exchange_id',
        'symbol',
        'price',
    ];

    protected $casts = [
        'price' => 'decimal:8',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the exchange that owns this price
     */
    public function exchange(): BelongsTo {
        return $this->belongsTo(Exchange::class);
    }
}
