#!/bin/sh
set -e
cd /var/www/html
if [ "$1" = "php-fpm" ]; then
  php artisan migrate --force
  php artisan config:cache
  php artisan route:cache
fi
exec "$@"
