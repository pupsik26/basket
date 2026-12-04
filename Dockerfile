# --- Composer dependencies (включая dev для тестов/анализа) ---
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --prefer-dist --optimize-autoloader

# --- Сборка фронтенда ---
FROM node:22-alpine AS frontend
WORKDIR /app/frontend
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci
COPY frontend/ ./
RUN npm run build

# --- Runtime: php-fpm + nginx + supervisord в одном контейнере ---
FROM php:8.3-fpm-alpine

RUN apk add --no-cache icu-dev oniguruma-dev libzip-dev nginx supervisor \
    && docker-php-ext-install -j"$(nproc)" intl mbstring opcache

WORKDIR /app

COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=frontend /app/frontend/dist ./frontend/dist

RUN mkdir -p runtime /run/nginx \
    && chown -R www-data:www-data runtime frontend/dist

COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisord.conf

EXPOSE 80

CMD ["supervisord", "-c", "/etc/supervisord.conf"]
