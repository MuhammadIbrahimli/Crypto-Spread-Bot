# Crypto Spread Developer Guide

This guide describes the Laravel structure and the main extension points in Crypto Spread, a Telegram alert service that compares cryptocurrency prices across exchanges.

## Arbitrage overview

An arbitrage opportunity is a price difference between markets that may allow a buyer to acquire an asset on one exchange and sell it on another. The application monitors prices and reports configured spreads; it does not execute trades. Fees, withdrawal limits, liquidity, market movement, and exchange access can change the outcome of any real trade.

## Laravel concepts used here

- **MVC:** routes, controllers, models, and services separate request handling from persistence and business rules.
- **Eloquent:** models represent database records and their relationships.
- **Dependency injection:** Laravel resolves services and interfaces through its container.
- **Queue jobs:** price fetching, arbitrage checks, and Telegram notifications can run asynchronously through Redis.
- **Artisan commands:** commands start the bot and price-fetching loop.

## Architecture

The application is organized around four responsibilities:

1. **Exchange adapters** retrieve prices through a shared interface.
2. **Price jobs** store current market observations.
3. **Arbitrage services and jobs** compare prices and persist qualifying alerts.
4. **Telegram services and jobs** deliver alerts to users with access enabled.

See [PROJECT_STRUCTURE.md](PROJECT_STRUCTURE.md) for the file map and data flow.

## Core components

### Models

- `User` stores Telegram identity and notification settings.
- `Exchange` stores enabled exchange configuration.
- `Price` stores an exchange's price for a symbol.
- `Alert` stores a detected spread and its notification state.

### Services

- `ArbitrageService.php` evaluates price observations and calculates the spread.
- `TelegramBotService.php` handles Telegram Bot API interaction.
- `ExchangeServiceInterface.php` defines the contract shared by exchange clients.
- Exchange-specific services implement that contract.
- `ExchangeServiceFactory.php` selects the appropriate exchange service.

### Jobs and commands

- `FetchPricesJob.php` retrieves prices.
- `CheckArbitrageJob.php` finds configured opportunities.
- `SendTelegramNotificationJob.php` sends notifications.
- `TelegramBotCommand.php` starts the bot process.
- `RunPriceFetcherCommand.php` starts repeated price retrieval.

## End-to-end flow

The price-fetcher command dispatches fetch jobs for its configured symbol and interval. Jobs contact enabled exchanges and persist observations. The arbitrage check compares prices for the same symbol, applies the configured threshold, and records qualifying alerts. Notification jobs send those alerts through Telegram according to each user's settings.

Use [QUICKSTART.md](QUICKSTART.md) for local setup and process commands.

## Extending the application

### Add an exchange

1. Implement `ExchangeServiceInterface` for the provider.
2. Add the provider endpoint and credentials, if required, to configuration.
3. Register the adapter in `ExchangeServiceFactory`.
4. Add or update database seed data and tests.
5. Confirm provider limits, symbol formats, and error handling.

### Add a Telegram command

1. Add a handler to the bot service/command implementation.
2. Validate the user and command input.
3. Keep long-running work in a queued job when appropriate.
4. Add tests for valid and invalid input.

### Change the alert threshold

Update the configuration or service rule used by `ArbitrageService`; avoid embedding thresholds independently in multiple adapters.

## Database and operations

Use migrations to change the schema and seeders for repeatable initial data. Queue processing requires Redis to be available and a running worker:

```bash
php artisan queue:work redis --tries=3
```

The main Laravel log is `storage/logs/laravel.log`. Use Tinker for read-only diagnostics and follow Laravel's migration guidance before changing production data.

## Security

- Store secrets in environment configuration, never in source control.
- Keep the bot password hashed and do not log it.
- Validate Telegram inputs and external API responses.
- Handle exchange outages and rate limits without crashing the worker.
- Treat alerts as information, not as guarantees of executable profit.

## Useful commands

```bash
php artisan list
php artisan migrate
php artisan migrate:rollback
php artisan db:seed
php artisan optimize:clear
php artisan queue:work redis
php artisan tinker
```