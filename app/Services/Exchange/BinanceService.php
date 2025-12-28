<?php

namespace App\Services\Exchange;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class BinanceService implements ExchangeServiceInterface {
    private Client $client;
    private string $baseUrl = 'https://api.binance.com/api/v3';

    public function __construct() {
        $this->client = new Client([
            'timeout' => 10,
            'verify' => true,
        ]);
    }

    /**
     * Get ticker price for a symbol
     */
    public function getTickerPrice(string $symbol): ?float {
        try {
            $normalizedSymbol = $this->normalizeSymbol($symbol);
            $response = $this->client->get("{$this->baseUrl}/ticker/price", [
                'query' => [
                    'symbol' => $normalizedSymbol,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (isset($data['price'])) {
                return (float) $data['price'];
            }

            Log::warning("Binance: Invalid response format", ['response' => $data]);
            return null;
        } catch (GuzzleException $e) {
            Log::error("Binance API error: " . $e->getMessage(), [
                'symbol' => $symbol,
                'exception' => $e,
            ]);
            return null;
        }
    }

    /**
     * Get exchange name
     */
    public function getName(): string {
        return 'Binance';
    }

    /**
     * Normalize symbol format (BTC/USDT -> BTCUSDT)
     */
    private function normalizeSymbol(string $symbol): string {
        return str_replace('/', '', $symbol);
    }
}
