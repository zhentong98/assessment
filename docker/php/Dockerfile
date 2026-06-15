# PHP 8.4 + FPM —— Laravel 11 运行环境 / runtime for Laravel 11
# 用 8.4 对齐宿主机 Composer 装的 vendor / match host PHP 8.4 used to install vendor
FROM php:8.4-fpm

# 系统依赖 / system dependencies
RUN apt-get update && apt-get install -y \
        git \
        curl \
        zip \
        unzip \
        libzip-dev \
        libpng-dev \
        libonig-dev \
        libxml2-dev \
    && rm -rf /var/lib/apt/lists/*

# PHP 扩展 / PHP extensions (Laravel + MySQL)
RUN docker-php-ext-install pdo_mysql mbstring bcmath exif pcntl zip

# Redis 扩展(通过 PECL)/ Redis extension via PECL
RUN pecl install redis && docker-php-ext-enable redis

# Composer(从官方镜像拷贝)/ Composer (copied from official image)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# 代码通过 docker-compose 的 volume 挂载进来 / code is mounted via compose volume
EXPOSE 9000
CMD ["php-fpm"]
