#!/usr/bin/env bash
set -e

if [ ! -f .env ]; then
    cp .env.example .env
    sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=mysql/' .env
    sed -i 's/^# *DB_HOST=.*/DB_HOST=db/' .env
    sed -i 's/^# *DB_PORT=.*/DB_PORT=3306/' .env
    sed -i 's/^# *DB_DATABASE=.*/DB_DATABASE=nawakara_prs/' .env
    sed -i 's/^# *DB_USERNAME=.*/DB_USERNAME=nawakara/' .env
    sed -i 's/^# *DB_PASSWORD=.*/DB_PASSWORD=secret/' .env
fi

if ! grep -q "^APP_KEY=base64:" .env; then
    php artisan key:generate --force
fi

php artisan config:clear

echo "Waiting for MySQL at ${DB_HOST:-db}:${DB_PORT:-3306}..."
until php -r "new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: 3306), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" 2>/dev/null; do
    sleep 2
done

echo "Running migrations and seeders..."
php artisan migrate --force --seed

echo "Starting Laravel server on 0.0.0.0:8000..."
exec php artisan serve --host=0.0.0.0 --port=8000
