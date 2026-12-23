FROM php:8.4-apache-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev unzip \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/* \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'zend.exception_ignore_args=On\nexpose_php=Off\ndisplay_errors=Off\n' > "$PHP_INI_DIR/conf.d/monitor.ini"
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY . .
COPY apache.conf /etc/apache2/sites-available/000-default.conf
RUN COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload -o --no-dev --no-scripts \
    && mkdir -p bootstrap/cache storage/logs storage/framework/views \
    && chown -R www-data:www-data bootstrap/cache storage
CMD ["sh", "start.sh"]
