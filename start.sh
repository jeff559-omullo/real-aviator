#!/bin/sh
set -e

cd /var/www/html/laravel

php artisan optimize:clear
php artisan migrate --force
php artisan storage:link || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

cd /var/www/html
exec php -S 0.0.0.0:${PORT:-10000} router.php
