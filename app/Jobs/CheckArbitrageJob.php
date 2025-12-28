<?php

namespace App\Jobs;

use App\Jobs\SendTelegramNotificationJob;
use App\Models\User;
use App\Services\ArbitrageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CheckArbitrageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $symbol = 'BTC/USDT'
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(ArbitrageService $arbitrageService): void
    {
        Log::debug("Checking arbitrage opportunities", [
            'symbol' => $this->symbol,
        ]);

        $alert = $arbitrageService->checkArbitrage($this->symbol);

        if ($alert) {
            // Dispatch notification job for all active users with alerts enabled
            $users = User::where('is_active', true)
                ->where('alerts_enabled', true)
                ->get();

            foreach ($users as $user) {
                SendTelegramNotificationJob::dispatch($user->telegram_id, $alert->id);
            }
        }
    }
}

