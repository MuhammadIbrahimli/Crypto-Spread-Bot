<?php

namespace App\Console\Commands;

use App\Jobs\CheckArbitrageJob;
use App\Jobs\FetchPricesJob;
use Illuminate\Console\Command;

class RunPriceFetcherCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'arbitrage:fetch-prices {symbol=BTC/USDT} {--interval=5}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Continuously fetch prices from exchanges and check for arbitrage opportunities';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $symbol = $this->argument('symbol');
        $interval = (int) $this->option('interval');

        $this->info("Starting price fetcher for {$symbol} with {$interval}s interval...");

        while (true) {
            // Fetch prices from all exchanges
            FetchPricesJob::dispatch($symbol);

            // Wait a bit for prices to be saved
            sleep(1);

            // Check for arbitrage opportunities
            CheckArbitrageJob::dispatch($symbol);

            $this->info("Prices fetched and arbitrage checked at " . now()->format('Y-m-d H:i:s'));

            sleep($interval);
        }

        return Command::SUCCESS;
    }
}

