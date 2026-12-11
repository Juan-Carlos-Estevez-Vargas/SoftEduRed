# Imagen de la app: PHP 8.5 con Apache, sirviendo solo la carpeta public/.
FROM php:8.5-apache

# Desde PHP 8.5, OPcache viene incluido en PHP y no se instala como extensión.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libzip-dev unzip curl \
    && docker-php-ext-install intl pdo_mysql zip pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && a2enmod rewrite headers deflate \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/softedured.ini"
# "zz-" para cargar después del security.conf de Debian, que si no vuelve a mostrar la versión.
COPY docker/apache-security.conf /etc/apache2/conf-enabled/zz-softedured.conf

WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache

COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/softedured-entrypoint

USER www-data
# Con varias copias detrás de un balanceador, este chequeo saca de rotación a la que falle.
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD if [ "${CONTAINER_ROLE:-web}" = "web" ]; then curl -fsS http://localhost/up >/dev/null; fi
ENTRYPOINT ["softedured-entrypoint"]
CMD ["apache2-foreground"]
