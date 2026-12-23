FROM php:8.5-fpm-alpine AS base

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions bcmath intl opcache pcntl pdo_pgsql

COPY docker/production/php.ini /usr/local/etc/php/conf.d/zz-production.ini

WORKDIR /var/www/html


FROM base AS build

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apk add --no-cache nodejs npm

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY package.json package-lock.json ./
RUN npm ci

COPY . .

ARG VITE_APP_NAME="Faro de Editais"
ENV VITE_APP_NAME=${VITE_APP_NAME}

# Wayfinder runs "php artisan" during the Vite build, so PHP and vendor must exist here.
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && npm run build \
    && rm -rf node_modules


FROM caddy:2-alpine AS web

COPY docker/production/Caddyfile /etc/caddy/Caddyfile
COPY --from=build /var/www/html/public /var/www/html/public


FROM base AS app

COPY --from=build --chown=www-data:www-data /var/www/html /var/www/html
COPY docker/production/entrypoint.sh /usr/local/bin/entrypoint

USER www-data

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]
