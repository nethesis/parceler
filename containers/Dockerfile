# syntax=docker/dockerfile:1

# Frontend build, copied into the php image for the Vite manifest and into the nginx image to serve the files
FROM node:26.15.0-alpine AS assets
WORKDIR /app
COPY package.json .
COPY package-lock.json .
COPY .npmrc .
RUN --mount=type=cache,target=/root/.npm \
    npm ci
COPY vite.config.ts .
COPY tsconfig.json .
COPY resources resources
RUN npm run build

FROM composer:2.11.3 AS vendor
WORKDIR /var/www/html
COPY composer.json .
COPY composer.lock .
RUN --mount=type=cache,target=/tmp/cache \
    composer install --no-dev --no-scripts --no-autoloader --ignore-platform-reqs

FROM mlocati/php-extension-installer:2.13.4 AS php-extension-installer

FROM php:8.5.14-fpm-alpine AS php
WORKDIR /var/www/html
ADD --chmod=777 \
    --checksum=sha256:206a8f9b2177703fc5aa924d85ad6c72e82413e2d09635b4c9c82a1b65b5b3d5 \
    https://github.com/eficode/wait-for/releases/download/v2.2.4/wait-for /usr/local/bin/wait-for
RUN --mount=type=bind,from=php-extension-installer,source=/usr/bin/install-php-extensions,target=/usr/local/bin/install-php-extensions \
    apk add --no-cache bash sqlite \
    && install-php-extensions pcntl redis opentelemetry protobuf opcache \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY containers/php/config/conf.d /usr/local/etc/php/conf.d/
COPY containers/php/config/php-fpm.d /usr/local/etc/php-fpm.d/
COPY --chmod=777 containers/php/entrypoint.sh /usr/local/sbin/entrypoint
COPY --from=vendor /var/www/html/vendor vendor
COPY composer.json .
COPY composer.lock .
COPY artisan .
COPY app app
COPY bootstrap bootstrap
COPY config config
COPY database database
COPY public public
COPY --from=assets /app/public/build public/build
COPY resources resources
COPY routes routes
COPY --chown=www-data:www-data storage storage
ARG COMPOSER_ALLOW_SUPERUSER=1
RUN --mount=type=bind,from=vendor,source=/usr/bin/composer,target=/usr/local/bin/composer \
    composer check-platform-reqs \
    && composer dump-autoload --optimize --no-dev \
    && echo -n "opcache.max_accelerated_files=" >> "$PHP_INI_DIR/conf.d/opcache.ini" \
    && echo $(find . -name "*.php" | wc -l | awk '{print (int($1/1000)+2)*1000}') >> "$PHP_INI_DIR/conf.d/opcache.ini"
VOLUME ["/var/www/html/storage"]
ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

FROM nginx:1.31.11-alpine AS nginx
WORKDIR /var/www/html
ADD --chmod=755 \
    --checksum=sha256:206a8f9b2177703fc5aa924d85ad6c72e82413e2d09635b4c9c82a1b65b5b3d5 \
    https://github.com/eficode/wait-for/releases/download/v2.2.4/wait-for /usr/local/bin/wait-for
# php's www-data group, to read the snapshots served through X-Accel-Redirect
RUN addgroup nginx www-data
COPY containers/nginx/config /etc/nginx
COPY --chmod=777 containers/nginx/90-wait-fpm.sh /docker-entrypoint.d/90-wait-fpm.sh
COPY public public
COPY --from=assets /app/public/build public/build
HEALTHCHECK CMD curl --fail --silent --output /dev/null http://localhost/status
