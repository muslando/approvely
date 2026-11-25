# Production image for Render (free web service).
# serversideup/php runs nginx + php-fpm as www-data on :8080 and can run
# Laravel automations (migrate, caches) on start via AUTORUN_ENABLED=true.
FROM serversideup/php:8.4-fpm-nginx

ENV PHP_OPCACHE_ENABLE=1 \
    AUTORUN_ENABLED=true \
    AUTORUN_LARAVEL_MIGRATION_ISOLATION=false \
    NGINX_HTTP_PORT=8080 \
    SSL_MODE=off \
    LOG_CHANNEL=stderr

WORKDIR /var/www/html

COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist

COPY --chown=www-data:www-data . .
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi

# Seed demo accounts on an empty database, after migrations (50-laravel-automations).
COPY --chmod=755 docker/60-demo-seed.sh /etc/entrypoint.d/60-demo-seed.sh

EXPOSE 8080
