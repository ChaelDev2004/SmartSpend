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
# Stage 2: PHP + Composer dependencies
# ============================================
FROM php:8.3-cli-bookworm AS composer

WORKDIR /app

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

# Install Imagick
RUN pecl install imagick \
    && docker-php-ext-enable imagick

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

# Copy Laravel source required for Composer autoload generation
COPY app ./app
COPY bootstrap ./bootstrap
COPY config ./config
COPY database ./database
COPY routes ./routes

RUN composer dump-autoload --optimize --no-dev

# Verify Linux filesystem + Composer autoload
RUN echo "=== STUDENT CONTROLLER CHECK ===" && \
    ls -la app/Http/Controllers/Student/ && \
    php -r "require 'vendor/autoload.php'; var_dump(class_exists('App\\\\Http\\\\Controllers\\\\Student\\\\StudentDashboardController'));"

# ============================================
# Stage 3: Laravel production
# ============================================
FROM php:8.3-cli-bookworm

WORKDIR /var/www/html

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

# Install Imagick
RUN pecl install imagick \
    && docker-php-ext-enable imagick

COPY --from=composer /app/vendor ./vendor

COPY . .

COPY --from=frontend /app/public/build ./public/build

RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

RUN chmod -R 775 storage bootstrap/cache

# Remove ALL generated Laravel cache files
RUN rm -f bootstrap/cache/*.php

EXPOSE 8080

CMD php artisan optimize:clear && \
    php artisan serve --host=0.0.0.0 --port=${PORT:-8080}