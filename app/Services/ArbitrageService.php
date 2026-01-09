<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Exchange;
use Illuminate\Support\Facades\Log;

class ArbitrageService {
    private const MIN_PROFIT_PERCENT = 0.1;
    private const EXCHANGE_FEE_PERCENT = 0; // 0.1% fee per exchange (buy + sell = 0.2%)

    /**
     * Check arbitrage opportunities for a symbol
     *
     * @param string $symbol Symbol to check (e.g., BTC/USDT)
     * @return Alert|null Alert if opportunity found, null otherwise
     */
    public function checkArbitrage(string $symbol): ?Alert {
        $exchanges = Exchange::where('is_active', true)
            ->orderBy('priority')
            ->get();    

        if ($exchanges->count() < 2) {
            Log::warning("Not enough active exchanges for arbitrage check", [
                'symbol' => $symbol,
                'exchanges_count' => $exchanges->count(),
            ]);
            return null;
        }

        $prices = $this->getLatestPrices($exchanges, $symbol);

        if (count($prices) < 2) {
            Log::warning("Not enough prices for arbitrage check", [
                'symbol' => $symbol,
                'prices_count' => count($prices),
            ]);
            return null;
        }

        // Find lowest buy price and highest sell price
        $buyExchange = null;
        $buyPrice = null;
        $sellExchange = null;
        $sellPrice = null;

        foreach ($prices as $exchangeName => $price) {
            if ($buyPrice === null || $price < $buyPrice) {
                $buyPrice = $price;
                $buyExchange = $exchangeName;
            }

            if ($sellPrice === null || $price > $sellPrice) {
                $sellPrice = $price;
                $sellExchange = $exchangeName;
            }
        }

        // Skip if same exchange
        if ($buyExchange === $sellExchange) {
            return null;
        }

        // Calculate profit percentage
        $profitPercent = (($sellPrice - $buyPrice) / $buyPrice) * 100;
        $netProfitPercent = $profitPercent - (self::EXCHANGE_FEE_PERCENT * 2);

        // Check if profit meets minimum threshold
        if ($netProfitPercent < self::MIN_PROFIT_PERCENT) {
            Log::debug("Arbitrage opportunity below threshold", [
                'symbol' => $symbol,
                'profit_percent' => $netProfitPercent,
                'min_profit' => self::MIN_PROFIT_PERCENT,
            ]);
            return null;
        }

        // Create alert
        $alert = Alert::create([
            'symbol' => $symbol,
            'buy_exchange' => $buyExchange,
            'sell_exchange' => $sellExchange,
            'buy_price' => $buyPrice,
            'sell_price' => $sellPrice,
            'profit_percent' => $netProfitPercent,
            'notified' => false,
        ]);

        Log::info("Arbitrage opportunity detected", [
            'alert_id' => $alert->id,
            'symbol' => $symbol,
            'buy_exchange' => $buyExchange,
            'sell_exchange' => $sellExchange,
            'profit_percent' => $netProfitPercent,
        ]);

        return $alert;
    }

    /**
     * Get latest prices from exchanges
     *
     * @param \Illuminate\Database\Eloquent\Collection $exchanges
     * @param string $symbol
     * @return array<string, float>
     */
    private function getLatestPrices($exchanges, string $symbol): array {
        $prices = [];

        foreach ($exchanges as $exchange) {
            $latestPrice = $exchange->getLatestPrice($symbol);

            if ($latestPrice && $latestPrice->created_at->gt(now()->subMinutes(1))) {
                $prices[$exchange->name] = (float) $latestPrice->price;
            }
        }

        return $prices;
    }
}
