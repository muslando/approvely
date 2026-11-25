#!/bin/sh
set -e
cd /var/www/html
php artisan demo:seed-if-empty --no-interaction
