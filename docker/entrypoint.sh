#!/bin/sh
set -e

# Ensure storage and bootstrap/cache are writable
chown -R www-data:www-data storage bootstrap/cache

# Run migrations if we're the FPM container
if [ "$1" = "php-fpm" ]; then
    # Wait for MySQL to be ready
    echo "Waiting for database..."
    until php -r "try { new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT'), getenv('DB_USERNAME'), getenv('DB_PASSWORD')); exit(0); } catch (Exception \$e) { exit(1); }"; do
        sleep 2
    done
    echo "Database is up, running migrations..."
    php artisan migrate --force
fi

exec "$@"
