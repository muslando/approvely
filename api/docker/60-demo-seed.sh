#!/bin/sh
set -e
cd /var/www/html
# Set DEMO_RESET_TOKEN to a new value to wipe and reload the demo data once on the next start.
if [ -n "$DEMO_RESET_TOKEN" ]; then
    php artisan demo:reset --force --once="$DEMO_RESET_TOKEN" --no-interaction
fi
php artisan demo:seed-if-empty --no-interaction
php artisan demo:sync-accounts --no-interaction
