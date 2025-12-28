<?php

namespace App\Services\Exchange;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class BybitService implements ExchangeServiceInterface
{
    private Client $client;
    private string $baseUrl = 'https://api.bybit.com/v5';

    public function __construct()
    {
        $this->client = new Client([
            'timeout' => 10,
            'verify' => true,
        ]);
    }

    /**
     * Get ticker price for a symbol
     */
    public function getTickerPrice(string $symbol): ?float
    {
        try {
            $normalizedSymbol = $this->normalizeSymbol($symbol);
            $response = $this->client->get("{$this->baseUrl}/market/tickers", [
                'query' => [
                    'category' => 'spot',
                    'symbol' => $normalizedSymbol,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (isset($data['result']['list'][0]['lastPrice'])) {
                return (float) $data['result']['list'][0]['lastPrice'];
            }

            Log::warning("Bybit: Invalid response format", ['response' => $data]);
            return null;
        } catch (GuzzleException $e) {
            Log::error("Bybit API error: " . $e->getMessage(), [
                'symbol' => $symbol,
                'exception' => $e,
            ]);
            return null;
        }
    }

    /**
     * Get exchange name
     */
    public function getName(): string
    {
        return 'Bybit';
    }

    /**
     * Normalize symbol format (BTC/USDT -> BTCUSDT)
     */
    private function normalizeSymbol(string $symbol): string
    {
        return str_replace('/', '', $symbol);
    }
}

