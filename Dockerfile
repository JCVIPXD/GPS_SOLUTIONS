# ==============================================================================
# Multi-Stage Dockerfile - GPS Solutions (Laravel / PHP 8.4 / React / Vite)
# ==============================================================================

# ------------------------------------------------------------------------------
# Stage 1: Frontend Builder (Node.js 22)
# ------------------------------------------------------------------------------
FROM node:22-alpine AS frontend-builder
WORKDIR /app

# Instalar dependencias de Node
COPY package.json package-lock.json ./
RUN npm ci

# Copiar archivos fuente y compilar assets con Vite
COPY . .
RUN npm run build

# ------------------------------------------------------------------------------
# Stage 2: Composer Builder (PHP Dependencies)
# ------------------------------------------------------------------------------
FROM composer:2 AS composer-builder
WORKDIR /app

# Instalar dependencias de PHP sin scripts ni dev
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs

# Copiar resto del proyecto y generar autoloader optimizado
COPY . .
RUN composer dump-autoload --optimize --no-dev

# ------------------------------------------------------------------------------
# Stage 3: Production Runtime (PHP 8.4 FPM Alpine + Nginx + Supervisor)
# ------------------------------------------------------------------------------
FROM php:8.4-fpm-alpine AS runtime

# Argumentos y variables de entorno
ENV TZ=America/Lima \
    DEBIAN_FRONTEND=noninteractive

# Instalar paquetes de sistema en runtime
RUN apk add --no-cache \
    nginx \
    supervisor \
    curl \
    bash \
    freetype \
    libjpeg-turbo \
    libpng \
    libwebp \
    libzip \
    icu-libs \
    oniguruma

# Instalar dependencias de compilación y extensiones PHP requeridas
RUN apk add --no-cache --virtual .build-deps \
    $PHPIZE_DEPS \
    freetype-dev \
    libjpeg-turbo-dev \
    libpng-dev \
    libwebp-dev \
    libzip-dev \
    icu-dev \
    oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        gd \
        bcmath \
        zip \
        opcache \
        pcntl \
        intl \
        exif \
        mbstring \
    && apk del .build-deps

# Configurar directorios de Nginx y Supervisor
RUN mkdir -p /run/nginx /var/log/supervisor /var/log/nginx /etc/supervisor/conf.d \
    && rm -rf /etc/nginx/conf.d

# Copiar configuraciones
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/php/php.ini $PHP_INI_DIR/conf.d/99-custom.ini
COPY docker/php/opcache.ini $PHP_INI_DIR/conf.d/opcache.ini
COPY docker/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Establecer directorio de trabajo
WORKDIR /var/www/html

# Copiar código fuente y artefactos compilados
COPY --chown=www-data:www-data . /var/www/html
COPY --from=composer-builder --chown=www-data:www-data /app/vendor /var/www/html/vendor
COPY --from=frontend-builder --chown=www-data:www-data /app/public/build /var/www/html/public/build

# Copiar script de entrypoint y asegurar permisos y finales de línea UNIX
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && \
    chmod +x /usr/local/bin/entrypoint.sh

# Preparar directorios de storage y bootstrap con permisos adecuados
RUN mkdir -p /var/www/html/storage/framework/cache/data \
             /var/www/html/storage/framework/sessions \
             /var/www/html/storage/framework/views \
             /var/www/html/storage/logs \
             /var/www/html/storage/app/public \
             /var/www/html/bootstrap/cache && \
    rm -f /var/www/html/bootstrap/cache/*.php && \
    chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache && \
    chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Exponer puerto HTTP
EXPOSE 80

# Iniciar contenedor con script de entrypoint
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
