<?php

namespace Database\Seeders;

use App\Models\Exchange;
use Illuminate\Database\Seeder;

class ExchangeSeeder extends Seeder {
    /**
     * Run the database seeds.
     */
    public function run(): void {
        $exchanges = [
            [
                'name' => 'Binance',
                'api_url' => 'https://api.binance.com/api/v3',
                'priority' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'OKX',
                'api_url' => 'https://www.okx.com/api/v5',
                'priority' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Bybit',
                'api_url' => 'https://api.bybit.com/v5',
                'priority' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($exchanges as $exchange) {
            Exchange::updateOrCreate(
                ['name' => $exchange['name']],
                $exchange
            );
        }
    }
}
