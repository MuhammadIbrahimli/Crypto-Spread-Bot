<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exchange extends Model {
    use HasFactory;

    protected $fillable = [
        'name',
        'api_url',
        'priority',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'priority' => 'integer',
    ];

    /**
     * Get prices for this exchange
     */
    public function prices(): HasMany {
        return $this->hasMany(Price::class);
    }

    /**
     * Get latest price for a symbol
     */
    public function getLatestPrice(string $symbol): ?Price {
        return $this->prices()
            ->where('symbol', $symbol)
            ->latest('created_at')
            ->first();
    }
}
