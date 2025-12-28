<?php

namespace App\Services\Exchange;

use App\Models\Exchange as ExchangeModel;

class ExchangeServiceFactory {
    /**
     * Create exchange service by name
     */
    public static function create(string $exchangeName): ?ExchangeServiceInterface {
        $exchangeName = strtolower($exchangeName);

        switch ($exchangeName) {
            case 'binance':
                return new BinanceService();
            case 'okx':
                return new OKXService();
            case 'bybit':
                return new BybitService();
            default:
                return null;
        }
    }

    /**
     * Create exchange service from model
     */
    public static function createFromModel(ExchangeModel $exchange): ?ExchangeServiceInterface {
        return self::create($exchange->name);
    }
}
