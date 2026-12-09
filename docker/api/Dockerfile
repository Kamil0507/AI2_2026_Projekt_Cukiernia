# Backend: PHP 8.4 + FPM. Obraz wspolny dla dev i demonstracji.
FROM php:8.4-fpm-alpine

# Zaleznosci rozszerzen. libpq-dev dla pdo_pgsql, reszta dla gd (obrazki produktow).
RUN apk add --no-cache \
        bash git unzip icu-dev libzip-dev libpq-dev oniguruma-dev \
        freetype-dev libjpeg-turbo-dev libpng-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql pgsql bcmath intl zip gd exif opcache \
    && apk del --no-network git

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/api/php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY docker/api/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

WORKDIR /var/www/html

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]
