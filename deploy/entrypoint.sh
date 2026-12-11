#!/bin/sh
set -e
cd /var/www/html

mkdir -p storage/app/private storage/framework/cache storage/framework/sessions \
         storage/framework/views storage/logs storage/fonts bootstrap/cache

# jangan chown -R seluruh lampiran (bisa sangat besar di NAS); berkas baru otomatis milik www-data
chown www-data:www-data storage storage/app storage/app/private
chown -R www-data:www-data storage/framework storage/logs storage/fonts bootstrap/cache

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force
fi

php artisan optimize
chown -R www-data:www-data storage/framework storage/logs bootstrap/cache

exec "$@"
