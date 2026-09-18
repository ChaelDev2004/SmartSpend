# ============================================
# Stage 1: Build frontend
# ============================================
FROM node:20-bookworm AS frontend

WORKDIR /app

COPY package*.json ./

RUN npm ci

COPY . .

RUN npm run build


# ============================================
# Stage 2: Laravel production
# ============================================
FROM php:8.3-cli-bookworm

WORKDIR /var/www/html

# ============================================
# System dependencies
# ============================================
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libcurl4-openssl-dev \
    libmagickwand-dev \
    imagemagick \
    unzip \
    git \
    curl \
    && rm -rf /var/lib/apt/lists/*

# ============================================
# PHP extensions
# ============================================
RUN docker-php-ext-configure gd \
    --with-freetype \
    --with-jpeg

RUN docker-php-ext-install -j$(nproc) \
    pdo_mysql \
    mbstring \
    zip \
    gd \
    bcmath \
    intl \
    curl

# Imagick
RUN pecl install imagick \
    && docker-php-ext-enable imagick

# ============================================
# Composer
# ============================================
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# ============================================
# Copy entire Laravel application
# ============================================
COPY . .

# ============================================
# Frontend build
# ============================================
COPY --from=frontend /app/public/build ./public/build

# ============================================
# Remove any cached Laravel files
# ============================================
RUN rm -f bootstrap/cache/*.php

# ============================================
# Install PHP dependencies AFTER application
# is copied into the final image
# ============================================
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

# ============================================
# Generate optimized autoload from FINAL image
# ============================================
RUN composer dump-autoload \
    --optimize \
    --no-dev \
    --no-scripts

# ============================================
# Verify Student controller
# ============================================
RUN echo "=== STUDENT CONTROLLER CHECK ===" && \
    ls -la app/Http/Controllers/Student/ && \
    php -r "require 'vendor/autoload.php'; var_dump(class_exists('App\\Http\\Controllers\\Student\\StudentDashboardController'));"

# ============================================
# Verify no lowercase Student controller exists
# ============================================
RUN echo "=== LOWERCASE STUDENT CHECK ===" && \
    find app/Http/Controllers -type f | grep -i "studentdashboardcontroller" || true

# ============================================
# Laravel storage directories
# ============================================
RUN mkdir -p \
    storage/app/public/contents \
    storage/app/public/events \
    storage/app/public/documents \
    storage/app/public/chat/files \
    storage/app/public/profiles \
    storage/app/public/profile_images \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Do not bake a Windows junction / broken public/storage into the image.
# The real link is created at container start.
RUN rm -rf public/storage

RUN chmod -R 775 storage bootstrap/cache

# Remove generated Laravel cache
RUN rm -f bootstrap/cache/*.php

EXPOSE 8080

# ============================================
# Start Laravel
# ============================================
# Recreate the public/storage -> storage/app/public link every boot.
# Without this link, older /storage/... URLs 404. New URLs use /media/...
# IMPORTANT: uploaded files live in storage/app/public. On Railway/Docker
# that folder is wiped on every redeploy unless you attach a persistent volume.
CMD php artisan optimize:clear && \
    rm -rf public/storage && \
    php artisan storage:link && \
    php artisan serve --host=0.0.0.0 --port=${PORT:-8080}