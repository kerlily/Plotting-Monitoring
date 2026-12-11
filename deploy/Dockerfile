# syntax=docker/dockerfile:1

FROM php:8.3-fpm-alpine AS app

COPY --from=ghcr.io/mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql gd intl opcache zip bcmath exif
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# lapisan terpisah supaya build ulang cepat kalau hanya kode yang berubah
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && mkdir -p storage/app/private storage/framework/cache storage/framework/sessions \
                storage/framework/views storage/logs storage/fonts bootstrap/cache

COPY deploy/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY deploy/fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY deploy/entrypoint.sh /usr/local/bin/entrypoint.sh
# file dari Windows biasanya berakhiran CRLF dan merusak skrip shell
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]


FROM nginx:1.27-alpine AS web

COPY deploy/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
