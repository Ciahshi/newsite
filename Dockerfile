FROM php:8.3-apache
RUN apt-get update && apt-get install -y libpq-dev && docker-php-ext-install pdo_pgsql && rm -rf /var/lib/apt/lists/* \
 && mv $PHP_INI_DIR/php.ini-production $PHP_INI_DIR/php.ini \
 && printf 'upload_max_filesize=4M\npost_max_size=5M\nexpose_php=Off\n' > $PHP_INI_DIR/conf.d/app.ini
COPY lib.php /var/www/lib.php
COPY public/ /var/www/html/
CMD sed -i "s/Listen 80$/Listen ${PORT:-80}/" /etc/apache2/ports.conf; sed -i "s/:80>/:${PORT:-80}>/" /etc/apache2/sites-enabled/000-default.conf; exec apache2-foreground
