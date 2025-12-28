<?php

namespace App\Services\Exchange;

interface ExchangeServiceInterface {
    /**
     * Get ticker price for a symbol
     *
     * @param string $symbol Symbol in format BTC/USDT
     * @return float|null Price or null if error
     */
    public function getTickerPrice(string $symbol): ?float;

    /**
     * Get exchange name
     */
    public function getName(): string;
}
