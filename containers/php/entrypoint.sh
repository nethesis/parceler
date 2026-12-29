#!/usr/bin/env sh

set -e

wait_for_php_fpm() {
    wait-for "${PHP_HOST:?Missing PHP_HOST}:${PHP_PORT:?Missing PHP_PORT}" -t 60
}

wait_for_redis() {
    wait-for "${REDIS_HOST:?Missing REDIS_HOST}:${REDIS_PORT:-6379}" -t 60
}

if [ "$1" = "php-fpm" ]; then
    php artisan optimize
    php artisan migrate --force
    php artisan db:seed --force
    if [ "$(id -u)" = '0' ]; then
        chown -R www-data:www-data storage
    fi
    # nginx reaches the snapshots inside through php's group
    mkdir -p storage/app/private
    chmod g+x storage/app/private
    wait_for_redis
    exec "$@"
elif [ "$1" = "scheduler" ]; then
    wait_for_php_fpm
    wait_for_redis
    php artisan optimize
    exec su -s /bin/sh -c "php artisan schedule:work --quiet" www-data
elif [ "$1" = "worker" ]; then
    wait_for_php_fpm
    wait_for_redis
    php artisan optimize
    exec su -s /bin/sh -c "php artisan queue:work --tries=3" www-data
else
    exec "$@"
fi
