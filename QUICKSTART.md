# Quick Start

## 1. Install dependencies

```bash
composer install
```

## 2. Configure the environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` and configure:

- `TELEGRAM_BOT_TOKEN` — token from [@BotFather](https://t.me/BotFather)
- `TELEGRAM_BOT_PASSWORD` — password required to access the bot
- MySQL database connection settings
- Redis connection settings

## 3. Start Docker services

```bash
docker-compose up -d
```

## 4. Run migrations and seeders

```bash
php artisan migrate
php artisan db:seed
```

## 5. Start the application processes

Run these commands in separate terminals:

**Queue worker**

```bash
php artisan queue:work redis --tries=3
```

**Telegram bot**

```bash
php artisan telegram:bot
```

**Price fetcher** (example: fetch BTC/USDT every five seconds)

```bash
php artisan arbitrage:fetch-prices BTC/USDT --interval=5
```

## 6. Use the bot

1. Open the bot in Telegram and send `/start`.
2. Send `/set_password YOUR_PASSWORD`, using the password configured in `.env`.
3. The bot can then send arbitrage notifications.

## Check the application

Follow the Laravel log:

```bash
tail -f storage/logs/laravel.log
```

Inspect stored records with Tinker:

```bash
php artisan tinker
```

For example:

```php
\App\Models\Price::count();
\App\Models\Alert::count();
```