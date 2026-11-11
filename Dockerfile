FROM php:8.5-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip libpq-dev libzip-dev libonig-dev libfreetype6-dev libjpeg62-turbo-dev libpng-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_pgsql mbstring bcmath zip gd \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

RUN printf '%s\n' \
    'opcache.enable=1' \
    'opcache.memory_consumption=64' \
    'opcache.interned_strings_buffer=8' \
    'opcache.max_accelerated_files=10000' \
    'opcache.validate_timestamps=0' \
    > /usr/local/etc/php/conf.d/opcache-production.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN mkdir -p storage/framework/cache/data \
        storage/framework/sessions storage/framework/views \
        storage/app/public storage/app/private storage/logs bootstrap/cache \
    && composer install --no-dev --prefer-dist \
        --optimize-autoloader --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache

RUN printf '%s\n' \
    '<VirtualHost *:10000>' \
    '    DocumentRoot /var/www/html/public' \
    '    <Directory /var/www/html/public>' \
    '        AllowOverride All' \
    '        Require all granted' \
    '    </Directory>' \
    '</VirtualHost>' \
    > /etc/apache2/sites-available/000-default.conf \
    && echo 'Listen 10000' > /etc/apache2/ports.conf

EXPOSE 10000

CMD ["sh", "-c", "php artisan migrate --force && if [ -n \"$INITIAL_OWNER_EMAIL\" ]; then php artisan app:create-owner --from-env || exit 1; fi && exec apache2-foreground"]
