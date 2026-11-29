FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends git libicu-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libxml2-dev libonig-dev libcurl4-openssl-dev libldap2-dev && docker-php-ext-configure gd --with-freetype --with-jpeg && docker-php-ext-install -j2 gd intl zip mysqli soap exif opcache mbstring curl ldap bcmath && rm -rf /var/lib/apt/lists/*
RUN git clone --depth 1 --branch v5.3.1 https://github.com/moodle/moodle.git /opt/moodle && test -d /opt/moodle/public && rm -rf /opt/moodle/.git
RUN sed -ri 's!/var/www/html!/opt/moodle/public!g' /etc/apache2/sites-available/000-default.conf && printf '<Directory /opt/moodle/public>\nRequire all granted\nAllowOverride None\nFallbackResource /r.php\n</Directory>\n' > /etc/apache2/conf-available/moodle.conf && a2enconf moodle
COPY php.ini /usr/local/etc/php/conf.d/academia.ini
RUN mkdir -p /var/moodledata && chown www-data:www-data /var/moodledata
WORKDIR /opt/moodle
