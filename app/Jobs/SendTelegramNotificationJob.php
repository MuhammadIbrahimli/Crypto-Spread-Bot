<?php

namespace App\Jobs;

use App\Models\Alert;
use App\Services\TelegramBotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendTelegramNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $telegramId,
        public int $alertId
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(TelegramBotService $telegramService): void
    {
        $alert = Alert::find($this->alertId);

        if (!$alert) {
            Log::warning("Alert not found for notification", [
                'alert_id' => $this->alertId,
            ]);
            return;
        }

        // Check if already notified
        if ($alert->notified) {
            Log::debug("Alert already notified, skipping", [
                'alert_id' => $this->alertId,
            ]);
            return;
        }

        $message = $telegramService->formatArbitrageAlert($alert);
        $success = $telegramService->sendMessage($this->telegramId, $message);

        if ($success) {
            $alert->update(['notified' => true]);
            Log::info("Arbitrage notification sent successfully", [
                'telegram_id' => $this->telegramId,
                'alert_id' => $this->alertId,
            ]);
        } else {
            Log::error("Failed to send arbitrage notification", [
                'telegram_id' => $this->telegramId,
                'alert_id' => $this->alertId,
            ]);
            throw new \Exception("Failed to send Telegram notification");
        }
    }
}

