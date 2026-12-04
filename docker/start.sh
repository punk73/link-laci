#!/bin/sh
# Container entrypoint for Render: cache config, migrate, then serve.
set -e
cd /app

if [ -z "$APP_KEY" ]; then
  echo "APP_KEY is not set. Generate one locally with: php artisan key:generate --show" >&2
  exit 1
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Free-tier databases can be slow to wake; retry migrations a few times.
n=0
until php artisan migrate --force --no-interaction; do
  n=$((n + 1))
  if [ "$n" -ge 5 ]; then
    echo "Migrations failed after $n attempts" >&2
    exit 1
  fi
  echo "Database not ready, retrying in 5s ($n/5)..." >&2
  sleep 5
done

exec frankenphp run --config /etc/caddy/Caddyfile
