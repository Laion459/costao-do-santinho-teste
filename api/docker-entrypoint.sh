#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Bootstrap .env if missing
if [ ! -f .env ]; then
    cp .env.example .env
fi

# Generate APP_KEY on first boot (idempotent: only if empty)
if ! grep -qE '^APP_KEY=.+' .env; then
    php artisan key:generate --force --no-ansi
fi

# Wait for MySQL to be reachable
echo "Waiting for database at ${DB_HOST:-db}:${DB_PORT:-3306} ..."
for i in $(seq 1 60); do
    if php -r "exit(@fsockopen(getenv('DB_HOST') ?: 'db', (int)(getenv('DB_PORT') ?: 3306)) ? 0 : 1);" 2>/dev/null; then
        echo "Database is up."
        break
    fi
    sleep 2
done

# Run migrations
php artisan migrate --force --no-ansi || echo "migrate failed (will retry on next boot)"

# Demo data apenas em ambiente local (nunca em staging/produção com APP_ENV adequado)
if [ "${APP_ENV:-local}" = "local" ]; then
    echo "APP_ENV=local: executando seed de demonstração (idempotente)..."
    php artisan db:seed --force --no-ansi || echo "db:seed failed (non-fatal; ver logs acima)"
fi

# Cache config for runtime
php artisan config:clear --no-ansi || true

exec "$@"
