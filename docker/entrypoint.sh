#!/bin/sh
set -e

if [ -z "$APP_KEY" ]; then
  export APP_KEY=$(php artisan key:generate --show)
fi

if [ "${RUN_MIGRATIONS}" = "true" ]; then
  php artisan migrate --force --isolated
fi

exec "$@"
