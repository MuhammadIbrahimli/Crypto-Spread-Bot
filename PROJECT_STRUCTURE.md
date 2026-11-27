# Crypto Spread Project Structure

## Main application directories

### `app/`

- **`Console/Commands/`** — Artisan commands for the Telegram bot and price fetcher
- **`Jobs/`** — queued work:
  - `FetchPricesJob.php` retrieves prices from exchanges
  - `CheckArbitrageJob.php` evaluates price differences
  - `SendTelegramNotificationJob.php` sends alerts
- **`Models/`** — Eloquent models for users, exchanges, prices, and alerts
- **`Services/`** — arbitrage and Telegram business logic
- **`Services/Exchange/`** — exchange adapter interface and integrations for Binance, OKX, and Bybit, plus the service factory

### `database/`

- **`migrations/`** — schema migrations
- **`seeders/`** — initial exchange and application data

### Other directories

- **`docker/`** — Nginx and PHP container configuration
- **`config/`** — application, database, queue, and service configuration
- **`routes/`** — Laravel routes

## Data flow

1. `FetchPricesJob` retrieves exchange prices and writes records to `prices`.
2. `CheckArbitrageJob` compares the current prices and creates an `alerts` record when a configured opportunity is found.
3. `SendTelegramNotificationJob` delivers eligible notifications through Telegram.

## Run the processes

```bash
php artisan queue:work redis
php artisan telegram:bot
php artisan arbitrage:fetch-prices BTC/USDT --interval=5
```

Run the queue worker, bot, and price-fetching command as separate processes.

## Main database entities

- `users` — Telegram user ID, password hash, and alert preference
- `exchanges` — exchange name, API URL, priority, and enabled status
- `prices` — exchange, trading symbol, price, and timestamp
- `alerts` — symbol, buy/sell exchanges, spread percentage, and notification state

See the migrations for the authoritative schema.

## Security and logs

Passwords are hashed with bcrypt. The bot requires password-based access, and the application writes diagnostic information to `storage/logs/laravel.log`. Never commit production credentials.