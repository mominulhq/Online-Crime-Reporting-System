FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers \
    && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && { echo 'expose_php = Off'; echo 'date.timezone = Asia/Dhaka'; } > /usr/local/etc/php/conf.d/ocrs.ini

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html
