FROM php:8.3-fpm-alpine

# System packages and build dependencies for Laravel + PostgreSQL
RUN apk add --no-cache \
        bash \
        curl \
        git \
        icu-dev \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        libzip-dev \
        oniguruma-dev \
        postgresql-dev \
        unzip \
        zip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        exif \
        gd \
        intl \
        mbstring \
        opcache \
        pcntl \
        pdo_pgsql \
        pgsql \
        zip


# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Recommended PHP settings for Laravel runtime
RUN { \
      echo "memory_limit=512M"; \
      echo "upload_max_filesize=64M"; \
      echo "post_max_size=64M"; \
      echo "max_execution_time=120"; \
      echo "opcache.enable=1"; \
      echo "opcache.validate_timestamps=1"; \
      echo "opcache.revalidate_freq=0"; \
    } > /usr/local/etc/php/conf.d/laravel.ini

WORKDIR /var/www/html

# Non-root user for safer local runtime
RUN addgroup -g 1000 -S laravel \
    && adduser -u 1000 -S laravel -G laravel

USER laravel

CMD ["php-fpm"]
