<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class TelegramBotService {
    private Client $client;
    private ?string $botToken;
    private ?string $apiUrl;

    public function __construct() {
        $this->botToken = config('services.telegram.bot_token');
        $this->apiUrl = $this->botToken ? "https://api.telegram.org/bot{$this->botToken}" : null;
        $this->client = new Client([
            'timeout' => 10,
            'verify' => true,
        ]);
    }

    /**
     * Send message to user
     *
     * @param string $chatId Telegram chat ID
     * @param string $message Message text
     * @return bool Success status
     */
    public function sendMessage(string $chatId, string $message): bool {
        if (!$this->apiUrl || !$this->botToken) {
            Log::error("Telegram bot token not configured");
            return false;
        }

        try {
            $response = $this->client->post("{$this->apiUrl}/sendMessage", [
                'json' => [
                    'chat_id' => $chatId,
                    'text' => $message,
                    'parse_mode' => 'HTML',
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (isset($data['ok']) && $data['ok'] === true) {
                return true;
            }

            Log::warning("Telegram API: Failed to send message", [
                'chat_id' => $chatId,
                'response' => $data,
            ]);

            return false;
        } catch (GuzzleException $e) {
            Log::error("Telegram API error: " . $e->getMessage(), [
                'chat_id' => $chatId,
                'exception' => $e,
            ]);
            return false;
        }
    }

    /**
     * Get updates from Telegram
     *
     * @param int|null $offset Update offset
     * @return array Updates array
     */
    public function getUpdates(?int $offset = null): array {
        if (!$this->apiUrl || !$this->botToken) {
            Log::error("Telegram bot token not configured");
            return [];
        }

        try {
            $params = [];
            if ($offset !== null) {
                $params['offset'] = $offset;
            }

            $response = $this->client->get("{$this->apiUrl}/getUpdates", [
                'query' => $params,
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (isset($data['ok']) && $data['ok'] === true) {
                return $data['result'] ?? [];
            }

            Log::warning("Telegram API: Failed to get updates", [
                'response' => $data,
            ]);

            return [];
        } catch (GuzzleException $e) {
            Log::error("Telegram API error: " . $e->getMessage(), [
                'exception' => $e,
            ]);
            return [];
        }
    }

    /**
     * Format arbitrage alert message
     *
     * @param \App\Models\Alert $alert
     * @return string Formatted message
     */
    public function formatArbitrageAlert(\App\Models\Alert $alert): string {
        return "🚀 <b>Arbitrage Opportunity!</b>\n\n" .
            "Pair: <b>{$alert->symbol}</b>\n" .
            "Buy on <b>{$alert->buy_exchange}</b>: {$alert->buy_price}\n" .
            "Sell on <b>{$alert->sell_exchange}</b>: {$alert->sell_price}\n" .
            "Profit: <b>{$alert->profit_percent}%</b>\n\n" .
            "Time: " . $alert->created_at->format('Y-m-d H:i:s');
    }
}
