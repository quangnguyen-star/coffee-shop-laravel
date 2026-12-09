# syntax=docker/dockerfile:1
# coffee-shop-laravel-bukr — Laravel on PHP, serving on 0.0.0.0:$PORT in the foreground via bin/serve.
FROM node:20-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM php:8.3-cli-alpine
COPY --from=ghcr.io/mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apk add --no-cache bash \
    && install-php-extensions pdo_pgsql pgsql gd zip bcmath mbstring
WORKDIR /app
ENV COMPOSER_NO_SECURITY_BLOCKING=1
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && chmod -R a+rwX storage bootstrap/cache \
    && composer dump-autoload --no-dev --optimize
ENV PORT=8080
EXPOSE 8080
CMD ["bin/serve"]
