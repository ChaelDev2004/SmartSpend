# ============================================
# Stage 1: Build frontend
# ============================================
FROM node:20-bookworm AS frontend

WORKDIR /app

# Railway/Docker often set NODE_ENV=production, which skips Vite (devDependency).
ENV NODE_ENV=development
ENV NPM_CONFIG_PRODUCTION=false

COPY package*.json ./

RUN npm ci --include=dev

COPY . .

RUN npm run build


# ============================================
# Stage 2: Laravel production
# ============================================
FROM php:8.3-cli-bookworm

WORKDIR /var/www/html

# Keep container clock aligned with APP_TIMEZONE (attendance Time In / due dates).
ENV TZ=Asia/Manila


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


# ============================================
# Imagick (best-effort — do not fail the whole image build)
# ============================================
RUN pecl install imagick \
    && docker-php-ext-enable imagick \
    || echo "WARNING: imagick extension skipped"


# ============================================
# Composer
# ============================================
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer


# ============================================
# PHP upload configuration
# ============================================
RUN printf '%s\n' \
    'upload_max_filesize = 512M' \
    'post_max_size = 512M' \
    'max_execution_time = 600' \
    'max_input_time = 600' \
    'memory_limit = 512M' \
    'max_file_uploads = 20' \
    > /usr/local/etc/php/conf.d/uploads.ini


# ============================================
# Copy entire Laravel application
# ============================================
COPY . .


# ============================================
# Frontend build
# ============================================
COPY --from=frontend /app/public/build ./public/build


# ============================================
# Remove Laravel cached files
# ============================================
RUN rm -f bootstrap/cache/*.php


# ============================================
# Install PHP dependencies
# ============================================
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts


# ============================================
# Generate optimized autoload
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
# Verify Student controller casing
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


# ============================================
# Remove existing storage link
# ============================================
RUN rm -rf public/storage


# ============================================
# Permissions
# ============================================
RUN chmod -R 775 storage bootstrap/cache


# ============================================
# Remove generated Laravel cache
# ============================================
RUN rm -f bootstrap/cache/*.php


# ============================================
# Verify PHP upload configuration
# ============================================
RUN php -i | grep -E \
    "upload_max_filesize|post_max_size|max_execution_time|max_input_time|memory_limit"


# ============================================
# Port
# ============================================
EXPOSE 8080


# ============================================
# Start Laravel + daily scheduler (auto-archive classes)
# ============================================
CMD php artisan optimize:clear && \
    php artisan migrate --force && \
    rm -rf public/storage && \
    php artisan storage:link && \
    php artisan classes:archive-ended-semesters && \
    php artisan schedule:work & \
    php artisan serve \
    --host=0.0.0.0 \
    --port=${PORT:-8080}