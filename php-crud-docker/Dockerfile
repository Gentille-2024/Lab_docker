# =========================================================
#  Web tier: Apache + PHP 8.2
#  (two copies of this container run behind the Nginx load balancer)
# =========================================================
FROM php:8.2-apache

# PHP extensions: MySQL (pdo_mysql) and Redis (shared sessions)
RUN docker-php-ext-install pdo pdo_mysql \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /tmp/pear \
    && a2enmod rewrite headers remoteip

# Apache virtual host: serve only the /public folder
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf

# PHP runtime settings
COPY docker/php/app.ini /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www/html
COPY . /var/www/html

RUN mkdir -p public/uploads/students \
    && chown -R www-data:www-data /var/www/html

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
  CMD curl -fs http://localhost/login > /dev/null || exit 1

# Make sure Apache can write uploaded photos to the volume, then start Apache
CMD ["sh", "-c", "mkdir -p /var/www/html/public/uploads/students && chown -R www-data:www-data /var/www/html/public/uploads && exec apache2-foreground"]
