<?php

namespace App\Jobs;

use App\Models\Exchange;
use App\Models\Price;
use App\Services\Exchange\ExchangeServiceFactory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class FetchPricesJob implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public string $symbol;

    /**
     * Create a new job instance.
     */
    public function __construct(string $symbol = 'BTC/USDT') {
        $this->symbol = $symbol;
    }

    /**
     * Execute the job.
     */
    public function handle(): void {
        $exchanges = Exchange::where('is_active', true)
            ->orderBy('priority')
            ->get();

        foreach ($exchanges as $exchange) {
            try {
                $service = ExchangeServiceFactory::createFromModel($exchange);

                if (!$service) {
                    Log::warning("Exchange service not found", [
                        'exchange' => $exchange->name,
                    ]);
                    continue;
                }

                $price = $service->getTickerPrice($this->symbol);

                if ($price !== null) {
                    Price::create([
                        'exchange_id' => $exchange->id,
                        'symbol' => $this->symbol,
                        'price' => $price,
                    ]);

                    Log::debug("Price fetched successfully", [
                        'exchange' => $exchange->name,
                        'symbol' => $this->symbol,
                        'price' => $price,
                    ]);
                } else {
                    Log::warning("Failed to fetch price", [
                        'exchange' => $exchange->name,
                        'symbol' => $this->symbol,
                    ]);
                }

                // Small delay to respect API rate limits
                usleep(200000); // 200ms
            } catch (\Exception $e) {
                Log::error("Error fetching price from exchange", [
                    'exchange' => $exchange->name,
                    'symbol' => $this->symbol,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
