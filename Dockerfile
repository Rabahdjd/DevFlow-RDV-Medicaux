FROM php:8.2-apache

RUN docker-php-ext-install -j$(nproc) pdo_mysql opcache
RUN a2enmod rewrite headers

RUN { \
        echo 'opcache.enable=1'; \
        echo 'opcache.memory_consumption=128'; \
        echo 'opcache.max_accelerated_files=4000'; \
    } > /usr/local/etc/php/conf.d/opcache.ini \
    && { \
        echo 'default_charset="UTF-8"'; \
        echo 'expose_php=Off'; \
        echo 'display_errors=Off'; \
        echo 'log_errors=On'; \
        echo 'error_log=/dev/stderr'; \
        echo 'date.timezone=Africa/Algiers'; \
    } > /usr/local/etc/php/conf.d/php-prod.ini \
    && echo 'AddDefaultCharset UTF-8' > /etc/apache2/conf-enabled/charset-utf8.conf

WORKDIR /var/www/html
COPY . /var/www/html/

RUN mkdir -p /var/www/html/uploads /var/www/html/logs \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 775 /var/www/html/uploads /var/www/html/logs

HEALTHCHECK --interval=15s --timeout=5s --start-period=5s --retries=3 \
    CMD php -r "exit(strpos(@file_get_contents('http://localhost/health.php'), '\"status\":') !== false ? 0 : 1);"

EXPOSE 80
CMD ["apache2-foreground"]
