FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite \
    && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

COPY html/ /var/www/html/
COPY installer/docker/entrypoint.sh /usr/local/bin/facepresence-entrypoint
RUN chmod 0755 /usr/local/bin/facepresence-entrypoint \
    && find /var/www/html -type d -exec chmod g-s {} + \
    && find /var/www/html -type d -exec chmod 0755 {} + \
    && find /var/www/html -type f -exec chmod 0644 {} +

ENTRYPOINT ["facepresence-entrypoint"]
CMD ["apache2-foreground"]
