<?php

namespace App\Services\Exchange;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class OKXService implements ExchangeServiceInterface {
    private Client $client;
    private string $baseUrl = 'https://www.okx.com/api/v5';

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
            $response = $this->client->get("{$this->baseUrl}/market/ticker", [
                'query' => [
                    'instId' => $normalizedSymbol,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (isset($data['data'][0]['last'])) {
                return (float) $data['data'][0]['last'];
            }

            Log::warning("OKX: Invalid response format", ['response' => $data]);
            return null;
        } catch (GuzzleException $e) {
            Log::error("OKX API error: " . $e->getMessage(), [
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
        return 'OKX';
    }

    /**
     * Normalize symbol format (BTC/USDT -> BTC-USDT)
     */
    private function normalizeSymbol(string $symbol): string {
        return str_replace('/', '-', $symbol);
    }
}
