FROM php:8.4-fpm

RUN apt-get update && apt-get install -y nginx libpq-dev libzip-dev unzip git \
    && docker-php-ext-install pdo_pgsql pcntl posix bcmath \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
RUN composer install --no-dev --optimize-autoloader --no-interaction

COPY docker/nginx.conf /etc/nginx/sites-available/default
EXPOSE 80
CMD ["sh", "-c", "php-fpm -D && nginx -g 'daemon off;'"]
