#!/bin/sh
set -e
cd /var/www/html
php artisan demo:seed-if-empty --no-interaction
php artisan demo:sync-passwords --no-interaction
