FROM php:8.4-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libzip-dev libonig-dev libicu-dev mariadb-client \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring intl zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . /var/www/html

WORKDIR /var/www/html/laravel
RUN mkdir -p bootstrap/cache storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
    && chmod -R ug+rwX bootstrap/cache storage
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

WORKDIR /var/www/html
RUN mkdir -p laravel/bootstrap/cache laravel/storage/framework/cache laravel/storage/framework/sessions laravel/storage/framework/views laravel/storage/logs \
    && chmod -R ug+rwX laravel/storage laravel/bootstrap/cache

COPY start.sh /usr/local/bin/aviator-start
RUN chmod +x /usr/local/bin/aviator-start

EXPOSE 10000
CMD ["/usr/local/bin/aviator-start"]
