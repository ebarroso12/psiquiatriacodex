FROM composer:2 AS composer

FROM php:8.3-apache
ARG MOODLE_TAG=v5.3.1
RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libxml2-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j2 gd intl zip mysqli soap exif opcache bcmath \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
RUN git clone --depth 1 --branch "$MOODLE_TAG" https://github.com/moodle/moodle.git /opt/moodle \
 && cd /opt/moodle \
 && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --classmap-authoritative --no-interaction --no-progress \
 && rm -rf /opt/moodle/.git
COPY apache-moodle.conf /etc/apache2/sites-available/000-default.conf
COPY mpm.conf /etc/apache2/mods-available/mpm_prefork.conf
COPY php.ini /usr/local/etc/php/conf.d/academia.ini
COPY config.php /opt/moodle/config.php
RUN chmod 644 /opt/moodle/config.php \
 && mkdir -p /var/moodledata && chown www-data:www-data /var/moodledata
WORKDIR /opt/moodle
