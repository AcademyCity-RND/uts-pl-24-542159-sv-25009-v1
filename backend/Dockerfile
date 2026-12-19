# ==========================================
# Multi-Stage Dockerfile Backend — JejakBarang
# Stage 1: Install Dependensi Composer (Produksi)
# ==========================================
FROM composer:2.11.4 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --prefer-dist --ignore-platform-reqs

COPY . /app
RUN composer dump-autoload --optimize --no-dev --no-scripts

# ==========================================
# Stage 2: Runtime FrankenPHP Alpine Non-Root
# ==========================================
FROM dunglas/frankenphp:1.14.2-php8.3-alpine

# Gunakan mirror dl-cdn Alpine yang stabil dan pasang hanya ekstensi produksi yang dibutuhkan
RUN sed -i 's|https://cdn.alpinelinux.org|https://dl-cdn.alpinelinux.org/alpine|' /etc/apk/repositories \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql \
    && apk del .build-deps

# Tambal CVE HIGH pada paket busybox bawaan Alpine
RUN apk upgrade --no-cache busybox busybox-binsh ssl_client

# Buat user & group non-root deterministik (UID/GID 1000)
RUN addgroup -g 1000 -S appgroup \
    && adduser -u 1000 -S -G appgroup appuser

WORKDIR /app

# Salin konfigurasi Caddyfile untuk FrankenPHP dan skrip entrypoint
COPY Caddyfile /etc/caddy/Caddyfile
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint
RUN chmod +x /usr/local/bin/docker-entrypoint

# Salin kode aplikasi dan hasil vendor dari Stage 1 dengan kepemilikan non-root
COPY --chown=appuser:appgroup . /app
COPY --from=vendor --chown=appuser:appgroup /app/vendor /app/vendor

# Konfigurasi environment bawaan FrankenPHP (port non-privileged 8080)
ENV SERVER_NAME=":8080"
ENV APP_ENV="production"
ENV FRANKENPHP_CONFIG="worker ./public/index.php"

# Siapkan kepemilikan direktori runtime Caddy & Laravel untuk user non-root
RUN mkdir -p /data/caddy /config/caddy \
        /app/storage/framework/cache \
        /app/storage/framework/sessions \
        /app/storage/framework/views \
        /app/storage/logs \
        /app/bootstrap/cache \
    && chown -R appuser:appgroup /app /data/caddy /config/caddy \
    && rm -f /app/bootstrap/cache/*.php \
    && chmod -R 775 /app/storage /app/bootstrap/cache

USER appuser

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/docker-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
