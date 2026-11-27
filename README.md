# Crypto Spread Bot

Crypto Spread is a Laravel application that monitors cryptocurrency prices across supported exchanges and sends Telegram alerts when it finds a configured arbitrage spread. The repository includes exchange integrations, queued price checks, an Eloquent data model, and Docker configuration.

## How it works

1. Price-fetching jobs request market prices for a symbol from configured exchanges.
2. The arbitrage service compares the prices and records qualifying opportunities.
3. Queued notification jobs send alerts to Telegram users who have completed bot access setup.

Supported exchange adapters in the repository include Binance, OKX, and Bybit. Availability and exchange API requirements depend on each provider's configuration.

## Requirements

- PHP and Composer (see `composer.json`)
- Docker and Docker Compose for the included service setup
- MySQL and Redis
- A Telegram bot token and a bot access password

## Quick start

For the complete local setup and commands, see [QUICKSTART.md](QUICKSTART.md).

```bash
composer install
cp .env.example .env
php artisan key:generate
docker-compose up -d
php artisan migrate
php artisan db:seed
```

Configure the database, Redis, `TELEGRAM_BOT_TOKEN`, and `TELEGRAM_BOT_PASSWORD` in `.env` before starting the worker, bot, and price-fetcher commands.

## Documentation

- [Quick start](QUICKSTART.md) — local prerequisites and startup commands
- [Developer documentation](DEVELOPER_DOCUMENTATION.md) — architecture, data flow, and extension points
- [Project structure](PROJECT_STRUCTURE.md) — main modules and database entities

## Security and operational notes

Keep Telegram credentials, exchange API keys, database passwords, and other secrets out of Git. Price differences do not guarantee that an executable or profitable trade is available; this project sends monitoring alerts and does not itself execute trades.

## License

See [LICENSE](LICENSE).