<?php

namespace App\Console\Commands;

use App\Models\Alert;
use App\Models\User;
use App\Services\TelegramBotService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class TelegramBotCommand extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:bot';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run Telegram bot to handle user commands';

    private TelegramBotService $telegramService;
    private int $lastUpdateId = 0;

    public function __construct(TelegramBotService $telegramService) {
        parent::__construct();
        $this->telegramService = $telegramService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int {
        $this->info('Telegram bot started. Listening for updates...');

        while (true) {
            $updates = $this->telegramService->getUpdates($this->lastUpdateId > 0 ? $this->lastUpdateId + 1 : null);

            foreach ($updates as $update) {
                $this->lastUpdateId = $update['update_id'];

                if (isset($update['message'])) {
                    $this->handleMessage($update['message']);
                }
            }

            sleep(1);
        }

        return Command::SUCCESS;
    }

    /**
     * Handle incoming message
     */
    private function handleMessage(array $message): void {
        $chatId = (string) $message['chat']['id'];
        $text = $message['text'] ?? '';

        Log::info("Telegram message received", [
            'chat_id' => $chatId,
            'text' => $text,
        ]);

        $command = explode(' ', $text)[0] ?? '';

        switch ($command) {
            case '/start':
                $this->handleStart($chatId);
                break;
            case '/set_password':
                $this->handleSetPassword($chatId, $text);
                break;
            case '/alerts_on':
                $this->handleAlertsOn($chatId);
                break;
            case '/alerts_off':
                $this->handleAlertsOff($chatId);
                break;
            case '/history':
                $this->handleHistory($chatId);
                break;
            default:
                $this->telegramService->sendMessage(
                    $chatId,
                    "Unknown command. Use /start to begin."
                );
                break;
        }
    }

    /**
     * Handle /start command
     */
    private function handleStart(string $chatId): void {
        $user = User::where('telegram_id', $chatId)->first();

        if ($user && $user->is_active) {
            $this->telegramService->sendMessage(
                $chatId,
                "Welcome back! You are already authenticated.\n\n" .
                    "Commands:\n" .
                    "/alerts_on - Enable arbitrage alerts\n" .
                    "/alerts_off - Disable arbitrage alerts\n" .
                    "/history - Show last arbitrage signals"
            );
        } else {
            $this->telegramService->sendMessage(
                $chatId,
                "Welcome to Arbitrage Scanner Bot! 🔍\n\n" .
                    "Please authenticate using:\n" .
                    "/set_password YOUR_PASSWORD"
            );
        }
    }

    /**
     * Handle /set_password command
     */
    private function handleSetPassword(string $chatId, string $text): void {
        $parts = explode(' ', $text, 2);
        $password = $parts[1] ?? '';

        if (empty($password)) {
            $this->telegramService->sendMessage(
                $chatId,
                "Please provide a password:\n/set_password YOUR_PASSWORD"
            );
            return;
        }

        $expectedPassword = config('services.telegram.bot_password');

        if (empty($expectedPassword)) {
            Log::error("Telegram bot password not configured");
            $this->telegramService->sendMessage(
                $chatId,
                "❌ Server configuration error. Please contact administrator."
            );
            return;
        }

        // Verify password
        if ($password !== $expectedPassword) {
            $this->telegramService->sendMessage(
                $chatId,
                "❌ Invalid password. Please try again."
            );
            return;
        }

        $user = User::firstOrCreate(
            ['telegram_id' => $chatId],
            [
                'password_hash' => Hash::make($password),
                'is_active' => true,
                'alerts_enabled' => true,
            ]
        );

        if (!$user->is_active) {
            $user->update(['is_active' => true]);
        }

        $this->telegramService->sendMessage(
            $chatId,
            "✅ Authentication successful!\n\n" .
                "Arbitrage alerts are now enabled.\n\n" .
                "Commands:\n" .
                "/alerts_on - Enable arbitrage alerts\n" .
                "/alerts_off - Disable arbitrage alerts\n" .
                "/history - Show last arbitrage signals"
        );
    }

    /**
     * Handle /alerts_on command
     */
    private function handleAlertsOn(string $chatId): void {
        $user = User::where('telegram_id', $chatId)->first();

        if (!$user || !$user->is_active) {
            $this->telegramService->sendMessage(
                $chatId,
                "❌ Please authenticate first using /set_password"
            );
            return;
        }

        $user->update(['alerts_enabled' => true]);

        $this->telegramService->sendMessage(
            $chatId,
            "✅ Arbitrage alerts enabled!"
        );
    }

    /**
     * Handle /alerts_off command
     */
    private function handleAlertsOff(string $chatId): void {
        $user = User::where('telegram_id', $chatId)->first();

        if (!$user || !$user->is_active) {
            $this->telegramService->sendMessage(
                $chatId,
                "❌ Please authenticate first using /set_password"
            );
            return;
        }

        $user->update(['alerts_enabled' => false]);

        $this->telegramService->sendMessage(
            $chatId,
            "⏸ Arbitrage alerts disabled!"
        );
    }

    /**
     * Handle /history command
     */
    private function handleHistory(string $chatId): void {
        $user = User::where('telegram_id', $chatId)->first();

        if (!$user || !$user->is_active) {
            $this->telegramService->sendMessage(
                $chatId,
                "❌ Please authenticate first using /set_password"
            );
            return;
        }

        $alerts = Alert::orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        if ($alerts->isEmpty()) {
            $this->telegramService->sendMessage(
                $chatId,
                "No arbitrage signals found yet."
            );
            return;
        }

        $message = "📊 <b>Last 10 Arbitrage Signals:</b>\n\n";

        foreach ($alerts as $alert) {
            $message .= $this->telegramService->formatArbitrageAlert($alert) . "\n\n";
        }

        $this->telegramService->sendMessage($chatId, $message);
    }
}
